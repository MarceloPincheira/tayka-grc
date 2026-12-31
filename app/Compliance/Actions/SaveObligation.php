<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\LegalData;
use App\Compliance\Models\ControlDecision;
use App\Compliance\Models\LegalObligation;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SaveObligation
{
    public function execute(User $actor, LegalData $data, ?int $id, ?int $onlyCompany = null): int
    {
        return DB::transaction(function () use ($id, $data, $actor, $onlyCompany) {
            $origin = $id === null ? null : LegalObligation::query()->findOrFail($id);
            $batch = $origin?->batch_id;
            $rows = $origin === null ? collect() : LegalObligation::query()
                ->when($batch !== null, fn ($query) => $query->where('batch_id', $batch), fn ($query) => $query->whereKey($id))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($id !== null) {
                $origin = $rows->get($id);
                abort_unless($origin && $this->canEdit($actor, $this->company($origin), $onlyCompany), 403);
                abort_if($origin->withdrawn_at !== null || $origin->batch_id !== $batch, 409);
            }

            $targets = $data->decision_id === null
                ? array_map('intval', $data->company_ids ?? [])
                : [$this->decisionCompany($data)];
            foreach ($targets as $company) {
                abort_unless($this->canEdit($actor, $company, $onlyCompany), 403);
            }
            Position::require($data->owner_position_id);

            // Las integraciones de una sociedad no cambian la pertenencia de las demás.
            if ($data->decision_id !== null || $onlyCompany !== null) {
                if (count($targets) !== 1 || ($origin?->batch_id !== null && $this->company($origin) !== $targets[0])) {
                    throw ValidationException::withMessages(['company_ids' => 'El destino debe coincidir con la empresa de origen.']);
                }

                return $this->save($actor, $data, $origin ?? new LegalObligation, $targets[0], $batch, true);
            }

            $batch ??= (string) Str::uuid();
            $primary = $origin ? $this->company($origin) : (count($targets) === 1 ? $targets[0] : null);
            if (($data->version_id !== null || $data->clear_version) && ! in_array($primary, $targets, true)) {
                throw ValidationException::withMessages(['version_id' => 'Edita el respaldo en la empresa correspondiente.']);
            }

            $byCompany = [];
            foreach ($rows as $row) {
                $company = $this->company($row);
                if (! $this->canEdit($actor, $company, null)) {
                    continue;
                }
                $byCompany[$company] = $row;
                if ($row->withdrawn_at === null && ! in_array($company, $targets, true)) {
                    $this->persist($actor, $row, ['company_id' => $company, 'batch_id' => $batch, 'withdrawn_at' => now()]);
                }
            }

            $first = null;
            foreach ($targets as $company) {
                $saved = $this->save($actor, $data, $byCompany[$company] ?? new LegalObligation, $company, $batch, $company === $primary);
                $first ??= $saved;
            }

            return $first ?? throw ValidationException::withMessages(['company_ids' => 'Selecciona al menos una empresa.']);
        });
    }

    private function company(LegalObligation $row): int
    {
        return $row->company_id ?? $row->decision()->firstOrFail()->scope->company_id;
    }

    private function canEdit(User $actor, int $company, ?int $onlyCompany): bool
    {
        return ($onlyCompany === null || $onlyCompany === $company)
            && $actor->allows('manage', 'control', null, $company, 'legal.update');
    }

    private function decisionCompany(LegalData $data): int
    {
        $scope = ControlDecision::query()->with('scope')->findOrFail($data->decision_id)->scope;
        if ($scope->period_until < $data->valid_from || $scope->period_from > $data->valid_until) {
            throw ValidationException::withMessages(['valid_from' => 'La vigencia debe coincidir al menos en parte con el período del alcance.']);
        }

        return $scope->company_id;
    }

    private function save(User $actor, LegalData $data, LegalObligation $row, int $company, ?string $batch, bool $primary): int
    {
        $values = $data->only('regulation', 'article', 'duty', 'valid_from', 'valid_until')->toArray();
        $values += ['company_id' => $company, 'batch_id' => $batch, 'withdrawn_at' => null];
        if (! $row->exists || $primary) {
            $values['owner_position_id'] = $data->owner_position_id;
            $values['owner_id'] = null;
            $values['status'] = $primary || $batch === null ? $data->status : 'pending';
        }
        if ($primary) {
            $values['decision_id'] = $data->decision_id ?? $row->decision_id;
            $values['version_id'] = $this->supportVersion($actor, $data, $row, $company);
        }

        return $this->persist($actor, $row, $values);
    }

    /** @param array<string, mixed> $values */
    private function persist(User $actor, LegalObligation $row, array $values): int
    {
        $before = $row->exists ? $row->getRawOriginal() : null;
        if (array_key_exists('owner_id', $values)) {
            $row->owner_id = null;
            unset($values['owner_id']);
        }
        $row->fill($values);
        if (! $row->exists || $row->isDirty()) {
            $row->author_id = $actor->id;
            $row->save();
            Audit::record('legal.save', 'legal_obligation', $row->id, ['before' => $before, 'after' => $row->getAttributes()]);
        }

        return $row->id;
    }

    private function supportVersion(User $actor, LegalData $data, LegalObligation $row, int $company): ?int
    {
        if ($data->version_id !== null) {
            $decision = $data->decision_id ?? $row->decision_id;
            if ($decision !== null) {
                Coverage::requireSupport($actor, $decision, $data->version_id);
            } else {
                $request = Coverage::valid(today()->toDateString())->where('v.id', $data->version_id)
                    ->where('v.company_id', $company)->where('r.company_id', $company)->first(['r.*']);
                if (! $request || ! EvidencePolicy::file($actor, $request)) {
                    throw ValidationException::withMessages(['version_id' => 'Selecciona una evidencia autorizada, vigente y aprobada de esta empresa.']);
                }
            }

            return $data->version_id;
        }
        if (! $row->exists || $data->clear_version) {
            return null;
        }
        if ($data->decision_id !== null && $row->decision_id !== $data->decision_id) {
            throw ValidationException::withMessages(['version_id' => 'Al cambiar de alcance elige una evidencia de destino o indica que quedará sin evidencia.']);
        }

        return $row->version_id;
    }
}
