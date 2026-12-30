<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\LegalData;
use App\Compliance\Models\ControlDecision;
use App\Compliance\Models\LegalObligation;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveObligation
{
    public function execute(User $actor, LegalData $data, ?int $id): int
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $company = ControlDecision::query()->with('scope')->findOrFail($data->decision_id)->scope->company_id;
            abort_unless($actor->allows('manage', 'control', null, $company, 'legal.update'), 403);
            Position::require($data->owner_position_id);
            $this->checkPeriod($data);

            $obligation = $id === null
                ? new LegalObligation
                : LegalObligation::query()->lockForUpdate()->findOrFail($id);

            if ($obligation->exists) {
                $prior = ControlDecision::query()->with('scope')->findOrFail($obligation->decision_id)->scope->company_id;
                abort_unless($actor->allows('manage', 'control', null, $prior, 'legal.update'), 403);
            }
            $before = $obligation->exists ? $obligation->getRawOriginal() : null;
            $values = $data->except('clear_version')->toArray();
            $values['version_id'] = $this->supportVersion($actor, $data, $obligation);
            $values['author_id'] = $actor->id;
            $values['updated_at'] = now();

            $obligation->fill($values);
            $obligation->owner_id = null;
            $obligation->save();

            Audit::record('legal.save', 'legal_obligation', $obligation->id, [
                'before' => $before,
                'after' => $values,
            ]);

            return $obligation->id;
        });
    }

    private function checkPeriod(LegalData $data): void
    {
        $decision = ControlDecision::query()->with('scope')->findOrFail($data->decision_id);
        $scope = $decision->scope;
        if ($scope->period_until < $data->valid_from || $scope->period_from > $data->valid_until) {
            throw ValidationException::withMessages([
                'valid_from' => 'La vigencia debe coincidir al menos en parte con el período del alcance.',
            ]);
        }
    }

    private function supportVersion(User $actor, LegalData $data, LegalObligation $obligation): ?int
    {
        if ($data->version_id !== null) {
            Coverage::requireSupport($actor, $data->decision_id, $data->version_id);

            return $data->version_id;
        }

        if (! $obligation->exists || $data->clear_version) {
            return null;
        }

        if ($obligation->decision_id !== $data->decision_id) {
            throw ValidationException::withMessages([
                'version_id' => 'Al cambiar de alcance elige una evidencia de destino o indica que quedará sin evidencia.',
            ]);
        }

        // Omitir una referencia que el usuario no ve conserva la asociación original.
        return $obligation->version_id;
    }
}
