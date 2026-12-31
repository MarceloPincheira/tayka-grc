<?php

namespace App\Diligence\Actions;

use App\Compliance\Policies\DocumentPolicy;
use App\Diligence\Data\QuestionnaireData;
use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\PackageArchive;
use App\Models\User;
use App\Risk\Data\RiskTitleData;
use App\Support\Services\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PrepareQuestionnaire
{
    public function __construct(private PackageArchive $archive) {}

    public function rename(User $actor, int $id, RiskTitleData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $item = Questionnaire::lockForUpdate()->findOrFail($id);
            abort_unless($item->accessible($actor, 'manage', 'diligence.update'), 403);
            abort_if($item->reviewed_at !== null, 409);
            if ($item->title !== $data->previous_name) {
                throw ValidationException::withMessages(['previous_name' => 'El título cambió. Actualiza la ficha antes de guardar.']);
            }
            if ($item->title !== $data->name) {
                $item->update(['title' => $data->name]);
                Audit::record('cuestionario.titulo', 'diligence_questionnaires', $id, $data->toArray());
            }
        });
    }

    public function create(User $user, QuestionnaireData $data): Questionnaire
    {
        abort_unless($user->allows('manage', 'diligence', null, $data->company_id, 'diligence.create') && DB::table('companies')->where('id', $data->company_id)->exists(), 403);

        return DB::transaction(function () use ($user, $data) {
            $previous = collect();
            if ($data->previous_id) {
                $parent = Questionnaire::lockForUpdate()->findOrFail($data->previous_id);
                abort_unless($parent->accessible($user) && $parent->company_id === $data->company_id
                    && $parent->direction === $data->direction && $parent->recipient === $data->recipient, 403);
                if ($data->package_id) {
                    abort_unless($parent->scope === $data->scope, 403);
                    $previous = $this->archive->draftAnswers($user, $parent, $data->package_id);
                } else {
                    $previous = Answer::where('questionnaire_id', $parent->id)->orderBy('id')->get()->keyBy('code');
                }
            }
            $questions = $data->questions ? $this->parse($data->questions) : $previous->pluck('question', 'code')->all();
            if (! $questions || count($questions) > 500) {
                throw ValidationException::withMessages(['questions' => 'Introduce de 1 a 500 preguntas por cuestionario.']);
            }
            $versions = array_keys(DocumentPolicy::permitted($user, $previous->pluck('versions')->flatten()));
            $controls = $previous->pluck('controls')->flatten()->unique()
                ->filter(fn ($control) => $user->allows('view', 'control', $control, $data->company_id))->all();
            $item = Questionnaire::create($data->except('questions', 'package_id')->toArray() + ['author_id' => $user->id]);
            foreach ($questions as $code => $question) {
                $old = $previous->get($code);
                $same = $old && $question === $old->question;
                Answer::create([
                    'questionnaire_id' => $item->id, 'previous_id' => $old?->id, 'code' => (string) $code, 'question' => $question,
                    'comparison' => $same ? 'igual' : ($old ? 'modificada' : 'nueva'),
                    'metric' => $same ? $old->metric : null, 'value' => $same ? $old->value : null,
                    'answer' => $same ? $old->answer : null,
                    'versions' => $same ? array_values(array_intersect($old->versions, $versions)) : [],
                    'controls' => $same ? array_values(array_intersect($old->controls, $controls)) : [],
                ]);
            }
            Audit::record('cuestionario.creado', 'diligence_questionnaires', $item->id, [
                'previous_id' => $data->previous_id, 'package_id' => $data->package_id, 'count' => count($questions),
            ]);

            return $item;
        });
    }

    /** @return array<array-key, string> */
    private function parse(string $questions): array
    {
        $items = [];
        foreach (preg_split('/\R/u', $questions) ?: [] as $i => $line) {
            if (! trim($line)) {
                continue;
            }
            [$code,$question] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
            if (! preg_match('/^[\p{L}\p{N}_\-.]{1,80}$/uD', $code) || ! $question || mb_strlen($question) > 5000 || isset($items[$code])) {
                throw ValidationException::withMessages(['questions' => 'Revisa la línea '.($i + 1).'. Usa un código único sin espacios, una barra vertical y la pregunta.']);
            }
            $items[$code] = $question;
        }

        return $items;
    }

    /**
     * Solo se comparan campos expresamente identificados en la misma empresa, alcance y período.
     *
     * @return list<Collection<int, \stdClass>>
     */
    public static function discrepancies(Questionnaire $item): array
    {
        $rows = DB::table('diligence_answers as a')->join('diligence_questionnaires as q', 'a.questionnaire_id', 'q.id')
            ->where(['q.company_id' => $item->company_id, 'q.scope' => $item->scope, 'q.period_from' => $item->period_from, 'q.period_until' => $item->period_until])
            ->where(fn ($q) => $q->where('q.id', $item->id)->orWhereNotNull('q.reviewed_at'))
            ->whereNotNull('a.metric')->whereNotNull('a.answered_at')->get(['a.id', 'a.questionnaire_id', 'a.code', 'a.metric', 'a.value']);

        return $rows->groupBy('metric')->filter(fn ($group) => $group->contains('questionnaire_id', $item->id) && $group->pluck('value')->uniqueStrict()->count() > 1)
            ->values()->all();
    }
}
