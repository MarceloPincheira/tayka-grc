<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\LegalData;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveObligation
{
    public function execute(User $actor, LegalData $data, ?int $id): void
    {
        DB::transaction(function () use ($id, $data, $actor) {
            abort_unless($actor->allows('manage', 'control'), 403);
            Position::require($data->owner_position_id);
            $decision = Coverage::decisions()->where('d.id', $data->decision_id)->firstOrFail();
            if ($decision->period_until < $data->valid_from || $decision->period_from > $data->valid_until) {
                throw ValidationException::withMessages(['valid_from' => 'La vigencia debe coincidir al menos en parte con el período del alcance.']);
            }
            $query = DB::table('legal_obligations')->where('id', $id)->lockForUpdate();
            $before = $id !== null ? $query->firstOrFail() : null;
            $values = $data->except('clear_version')->toArray() + ['author_id' => $actor->id, 'updated_at' => now()];
            if ($data->version_id !== null) {
                Coverage::requireSupport($actor, $decision->id, $data->version_id);
            } elseif ($before && ! $data->clear_version) {
                if ($before->decision_id !== $decision->id) {
                    throw ValidationException::withMessages(['version_id' => 'Al cambiar de alcance elige una evidencia de destino o indica que quedará sin evidencia.']);
                }
                // La ausencia de una referencia visible no autoriza a borrar la asociación anterior.
                $values['version_id'] = $before->version_id;
            }
            if ($before) {
                $query->update($values + ['owner_id' => null]);
            } else {
                $id = DB::table('legal_obligations')->insertGetId($values + ['created_at' => now()]);
            }
            Audit::record('legal.save', 'legal_obligation', $id, ['before' => $before, 'after' => $values]);
        });
    }
}
