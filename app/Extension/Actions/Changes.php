<?php

namespace App\Extension\Actions;

use App\Extension\Data\ChangeDecisionData;
use App\Extension\Data\ChangeRequestData;
use App\Extension\Data\ChangeReviewData;
use App\Extension\Data\ChangeStepData;
use App\Extension\Data\VersionData;
use App\Extension\Models\ChangeEvent;
use App\Extension\Models\ChangeRequest;
use App\Extension\Models\ChangeVersion;
use App\Extension\Models\ExtensionProof;
use App\Extension\Policies\ChangePolicy;
use App\Extension\Queries\References;
use App\Extension\Services\Revision;
use App\Identity\Models\Position;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class Changes
{
    private const EDITABLE = ['pendiente', 'aprobado', 'rechazado'];

    public function save(User $actor, ChangeRequestData $data, ?int $id = null): int
    {
        return DB::transaction(function () use ($actor, $data, $id) {
            $company = $data->company_id;
            if ($id === null) {
                Revision::creating($actor, 'changes', $company, $data->owner_position_id);
                $record = new ChangeRequest(['company_id' => $company]);
            } else {
                $record = ChangePolicy::get($actor, $id, 'manage', 'changes.update');
                abort_unless($record->company_id === $company, 403);
                Revision::current($record->version, $data->version);
                Revision::require(in_array($record->status, self::EDITABLE, true), 'version', 'El cambio ya empezó a ejecutarse.');
                Position::require($data->owner_position_id);
            }
            $refs = new References($actor, $company);
            $previous = $record->exists ? $this->current($record, $record->version)->details : [];
            $linked = 0;
            foreach (['assets', 'processes', 'people', 'services', 'controls'] as $field) {
                $refs->select($field, $previous[$field] ?? [], true);
                $linked += count($refs->select($field, $data->{$field}, true));
            }
            Revision::require($linked > 0, 'processes', 'Selecciona al menos un registro afectado por el cambio.');
            foreach ([...$data->execution, ...$data->rollback] as $item) {
                Position::require((int) $item['position_id'], 'execution');
            }
            $record->name = $data->name;
            $record->owner_position_id = $data->owner_position_id;
            $record->status = 'pendiente';

            return Revision::append($actor, $record, $data->except('company_id', 'version')->toArray());
        });
    }

    private function current(ChangeRequest $record, int $version): ChangeVersion
    {
        Revision::current($record->version, $version);

        return $record->versions()->where('version', $version)->sole();
    }

    public function decision(User $actor, int $id, ChangeDecisionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = ChangePolicy::get($actor, $id, 'approve');
            $version = $this->current($record, $data->version);
            $votes = $version->events()->where('kind', 'decisión')->get();
            Revision::require($record->status === 'pendiente' && ! $votes->contains('author_id', $actor->id), 'decision', 'La decisión ya consta o la votación terminó.');
            $vote = $version->events()->create(['kind' => 'decisión', 'author_id' => $actor->id, 'details' => $data->except('version')->toArray()]);
            if ($data->decision === 'rechazar') {
                $record->update(['status' => 'rechazado']);
            } elseif ($votes->count() + 1 >= $version->details['required_approvals']) {
                $record->update(['status' => 'aprobado']);
            }
            Revision::trace($actor, $record->company_id, 'changes.decision', 'change_event', $vote->id, ['version_id' => $version->id, 'company_id' => $record->company_id]);
        });
    }

    public function step(User $actor, int $id, ChangeStepData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = ChangePolicy::get($actor, $id, 'manage', 'changes.execute');
            $version = $this->current($record, $data->version);
            $rollback = $data->kind === 'reversión';
            $states = $rollback ? ['ejecución', 'ejecutado', 'reversión'] : ['aprobado', 'ejecución'];
            Revision::require(in_array($record->status, $states, true), 'version', 'Comprueba las autorizaciones y la fase del cambio.');
            $next = $version->events()->where('kind', $data->kind)->count() + 1;
            $total = count($version->details[$rollback ? 'rollback' : 'execution']);
            Revision::require($data->step === $next && $next <= $total, 'step', 'Registra los pasos previstos en orden.');
            $event = $version->events()->create(['kind' => $data->kind, 'author_id' => $actor->id, 'proof_id' => ExtensionProof::store($actor, $data->evidence),
                'details' => $data->except('evidence', 'version', 'kind')->toArray()]);
            $record->update(['status' => $next === $total ? ($rollback ? 'revertido' : 'ejecutado') : $data->kind]);
            Revision::trace($actor, $record->company_id, 'changes.step', 'change_event', $event->id, ['version_id' => $version->id]);
        });
    }

    public function review(User $actor, int $id, ChangeReviewData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = ChangePolicy::get($actor, $id, 'manage', 'changes.review');
            $version = $this->current($record, $data->version);
            Revision::require(in_array($record->status, ['ejecutado', 'revertido'], true), 'review', 'Completa los pasos antes de la revisión.');
            (new References($actor, $record->company_id))->select('actions', $data->actions, true);
            $event = $version->events()->create(['kind' => 'revisión', 'author_id' => $actor->id, 'details' => $data->except('version')->toArray()]);
            $record->update(['status' => 'revisado']);
            Revision::trace($actor, $record->company_id, 'changes.review', 'change_event', $event->id, ['version_id' => $version->id]);
        });
    }

    public function close(User $actor, int $id, VersionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = ChangePolicy::get($actor, $id, 'manage', 'changes.close');
            $version = $this->current($record, $data->version);
            Revision::require($record->status === 'revisado' && $version->events()->where('kind', 'revisión')->exists(),
                'review', 'Falta completar la ejecución con evidencia y registrar la revisión posterior, o el cambio ya se cerró.');
            $steps = $version->events()->whereIn('kind', ['ejecución', 'reversión'])->get();
            Revision::require($steps->isNotEmpty() && $steps->every(fn ($step) => $step->proof_id && ExtensionProof::query()->sharedLock()->find($step->proof_id)?->verified() !== null),
                'evidence', 'Falta evidencia válida de uno o más pasos.');
            $record->update(['status' => 'cerrado', 'closed_at' => now(), 'closed_by' => $actor->id]);
            Revision::trace($actor, $record->company_id, 'changes.closed', 'change_request', $id, ['version_id' => $version->id]);
        });
    }

    public function proof(User $actor, int $id, int $item): Response
    {
        $record = ChangePolicy::get($actor, $id, 'view', 'changes.file');
        $event = ChangeEvent::query()->whereIn('version_id', $record->versions()->select('id')->getQuery())->find($item);

        return ExtensionProof::download($event?->proof_id);
    }
}
