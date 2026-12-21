<?php

namespace App\Diligence\Actions;

use App\Diligence\Data\AssignmentData;
use App\Diligence\Data\LibraryData;
use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\Backing;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AnswerResponsibilities
{
    /** @return list<int> */
    public static function recipients(Questionnaire $item, int $position, ?int $area = null): array
    {
        return User::whereKey(Position::holders($item->company_id, $position))->get()
            ->filter(fn (User $user) => $area === null ? $item->accessible($user) : $item->assignedTo($user, $area, $position))
            ->pluck('id')->all();
    }

    public static function assign(Questionnaire $item, Answer $answer, AssignmentData $data): void
    {
        Position::require($data->owner_position_id);
        $recipients = self::recipients($item, $data->owner_position_id, $data->area_id);
        if (! $recipients) {
            throw ValidationException::withMessages(['owner_position_id' => 'Elige un cargo del área y la empresa con un titular autorizado para consultar y actualizar el cuestionario.']);
        }
        $previous = $answer->owner_position_id;
        $answer->update($data->toArray() + ['owner_id' => null, 'answered_at' => null]);
        Audit::record('pregunta.asignada', 'diligence_answers', $answer->id, $data->toArray() + ['previous_owner_position_id' => $previous]);
        self::notifyQuestion($answer, $recipients);
    }

    public static function library(User $actor, Questionnaire $item, Answer $answer, LibraryData $data): void
    {
        $position = $data->owner_position_id ?? $answer->owner_position_id;
        if (! $position || ! self::recipients($item, $position)) {
            throw ValidationException::withMessages(['owner_position_id' => 'Elige un cargo con un titular autorizado para consultar este cuestionario y recibir los avisos de revalidación.']);
        }
        Position::require($position);
        $key = ['answer_id' => $answer->id, 'scope' => $data->scope];
        if ($data->assign_pending) {
            $entry = DB::table('diligence_library')->where($key)->whereNull('owner_position_id')->lockForUpdate()->first();
            if (! $entry) {
                throw ValidationException::withMessages(['scope' => 'Ya no hay un cargo pendiente en este ámbito. Actualiza el cuestionario.']);
            }
            DB::table('diligence_library')->where('id', $entry->id)->update(['owner_id' => null, 'owner_position_id' => $position, 'updated_at' => now()]);
            Audit::record('biblioteca.responsable', 'diligence_library', $entry->id, $key + ['owner_position_id' => $position, 'legacy_owner_removed' => $entry->owner_id !== null]);

            return;
        }
        Backing::validate($actor, $item->company_id, $answer->versions, $answer->controls);
        if (DB::table('diligence_library')->where($key)->exists()) {
            throw ValidationException::withMessages(['scope' => 'Esta respuesta ya se incorporó a ese ámbito.']);
        }
        $fields = $key + ['owner_position_id' => $position, 'approved_by' => $actor->id];
        $library = DB::table('diligence_library')->insertGetId($fields + ['created_at' => now()]);
        Audit::record('biblioteca.aprobada', 'diligence_library', $library, $fields);
    }

    /** @param list<int> $recipients */
    public static function notifyQuestion(Answer $answer, array $recipients): void
    {
        foreach ($recipients as $user) {
            Inbox::send($user, "pregunta.$answer->id.$user.$answer->due_on", "Pregunta $answer->code asignada hasta $answer->due_on.",
                "/terceros?id=$answer->questionnaire_id#pregunta-$answer->id");
        }
    }
}
