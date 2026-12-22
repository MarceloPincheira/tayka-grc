<?php

namespace App\Diligence\Services;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Diligence\Actions\AnswerResponsibilities;
use App\Diligence\Models\Answer;
use App\Diligence\Models\DeliveryPackage;
use App\Diligence\Models\Questionnaire;
use App\Models\User;
use App\Risk\Actions\Committee;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Backing
{
    /** La elegibilidad y el permiso de descarga se evalúan en cada operación, incluso antes del próximo barrido. */
    private static function candidates(): Builder
    {
        return DocumentPolicy::versions()->where(function ($query) {
            $query->whereIn('v.id', DocumentPolicy::current()->select('v.id'))
                ->orWhereIn('v.id', Coverage::valid(today()->toDateString())->select('v.id'));
        });
    }

    public static function current(int $id): ?object
    {
        $file = self::candidates()->where('v.id', $id)->first();
        if (! $file || self::candidates()->where('v.document_id', $file->document_id)->where('v.number', '>', $file->number)->exists()) {
            return null;
        }

        return $file;
    }

    /** @return list<array{id: int, name: string}> */
    public static function versions(User $user, int $company): array
    {
        return self::candidates()->where('v.company_id', $company)->orderByDesc('v.number')->get()
            ->unique('document_id')->filter(fn ($v) => DocumentPolicy::download($user, $v))
            ->map(fn ($v) => ['id' => $v->id, 'name' => $v->title.' · v'.$v->number])->values()->all();
    }

    /**
     * @param  array<int, int|numeric-string>  $versions
     * @param  array<int, int|numeric-string>  $controls
     */
    public static function validate(User $user, int $company, array $versions, array $controls): void
    {
        foreach ($versions as $id) {
            $file = self::current((int) $id);
            if (! $file || $file->company_id !== $company || ! DocumentPolicy::download($user, $file)) {
                throw ValidationException::withMessages(['versions' => 'Hay un respaldo sin vigencia o fuera de tu alcance. Selecciona las versiones actuales.']);
            }
        }
        foreach ($controls as $control) {
            abort_unless($user->allows('view', 'control', $control, $company) && DB::table('controls')->where('id', $control)->exists(), 403);
        }
    }

    /**
     * @param  array<int, int>  $versions
     * @return list<int>
     */
    public static function expired(array $versions): array
    {
        return array_values(array_filter($versions, fn ($id) => self::current((int) $id) === null));
    }

    public static function review(): void
    {
        self::notifyPendingQuestions();
        DB::table('diligence_library')->whereNull('invalidated_at')->eachById(function (object $row) {
            $answer = Answer::findOrFail($row->answer_id);
            $changed = self::expired($answer->versions);
            if (! $changed) {
                return;
            }
            DB::transaction(function () use ($row, $changed) {
                if (! DB::table('diligence_library')->where('id', $row->id)->whereNull('invalidated_at')->update(['invalidated_at' => now()])) {
                    return;
                }
                Audit::record('biblioteca.revalidacion', 'diligence_library', $row->id, ['versions' => $changed]);
            });
        });
        self::notifyInvalidatedLibrary();
        DB::table('diligence_packages')->whereNotNull('sent_at')->eachById(function (object $package) {
            foreach (self::expired(json_decode($package->versions, true)) as $version) {
                DB::transaction(function () use ($package, $version) {
                    $key = ['package_id' => $package->id, 'version_id' => $version];
                    if (! DB::table('diligence_alerts')->insertOrIgnore($key + ['created_at' => now()])) {
                        return;
                    }
                    Audit::record('entrega.respaldo_modificado', 'diligence_packages', $package->id, $key);
                    Committee::informOfficers(
                        "entrega.$package->id.$version",
                        "Cambió la versión #$version compartida con $package->recipient. Revisa la entrega #$package->id.",
                        DeliveryPackage::destination($package->questionnaire_id, $package->id),
                    );
                });
            }
        });
    }

    /** Un relevo recibe los pendientes de su cargo. La bandeja evita repetir cada aviso por destinatario. */
    private static function notifyPendingQuestions(): void
    {
        $pending = Answer::whereNull('answered_at')->whereNotNull('owner_position_id')->whereNotNull('area_id')->whereNotNull('due_on');
        Questionnaire::whereNull('reviewed_at')->whereIn('id', (clone $pending)->select('questionnaire_id'))
            ->eachById(function (Questionnaire $item) use ($pending) {
                DB::transaction(function () use ($item, $pending) {
                    $answers = (clone $pending)->where('questionnaire_id', $item->id)->sharedLock()->get();
                    $recipients = [];
                    foreach ($answers as $answer) {
                        $ids = $recipients[$answer->area_id][$answer->owner_position_id] ??=
                            AnswerResponsibilities::recipients($item, $answer->owner_position_id, $answer->area_id);
                        AnswerResponsibilities::notifyQuestion($answer, $ids);
                    }
                });
            });
    }

    private static function notifyInvalidatedLibrary(): void
    {
        DB::table('diligence_library as l')->join('diligence_answers as a', 'a.id', 'l.answer_id')
            ->whereNotNull('l.invalidated_at')->whereNotNull('l.owner_position_id')
            ->select('l.id', 'l.owner_position_id', 'l.answer_id', 'a.questionnaire_id')
            ->eachById(function (object $row) {
                $item = Questionnaire::findOrFail($row->questionnaire_id);
                foreach (AnswerResponsibilities::recipients($item, $row->owner_position_id) as $user) {
                    Inbox::send($user, "biblioteca.$row->id", "La respuesta #$row->answer_id requiere revalidación por cambios en su respaldo.", "/terceros?id=$item->id#pregunta-$row->answer_id");
                }
            }, column: 'l.id', alias: 'id');
    }
}
