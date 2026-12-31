<?php

namespace App\Workspace\Actions;

use App\Compliance\Models\ControlDecision;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Inbox;
use App\Workspace\Models\OperationalEvent;
use App\Workspace\Models\SupplierService;
use App\Workspace\Policies\OperationsPolicy;
use Illuminate\Support\Facades\DB;

final class OperationalReview
{
    /** @param array<string,mixed> $data */
    public function register(User $actor, string $kind, int $id, array $data): void
    {
        DB::transaction(function () use ($actor, $kind, $id, $data) {
            [$company,$source] = match ($kind) {
                'supplier' => $this->service($actor, $id, $data),
                'exception' => $this->compensate($actor, $id, $data['control']),
                'escalation' => $this->escalate($actor, $id, $data),
                'lesson' => $this->lesson($actor, $id, $data),
                default => abort(404)
            };
            if (isset($data['action'])) {
                $action = OperationsPolicy::authorizeSource($actor, 'actions', $data['action']);
                abort_unless($action->company_id === $company, 404);
                if ($kind === 'lesson') {
                    $data['responsible'] = Position::query()->whereKey($action->owner_position_id)->value('name');
                }
            }
            OperationalEvent::log($actor, $company, $source, $id, $kind, $data);
        });
    }

    /** @param array<string,mixed> $fields
     * @return array{int,string} */
    private function service(User $actor, int $id, array $fields): array
    {
        $service = SupplierService::visible($actor)->lockForUpdate()->findOrFail($id);
        abort_unless($actor->allows('manage', 'inventory', null, $service->company_id, 'services.review'), 403);
        $day = today()->toDateString();
        abort_if(($service->starts_on && $service->starts_on > $day) || ($service->ends_on && $service->ends_on < $day), 409);
        OperationsPolicy::authorizeProof($actor, $service->company_id, $fields['version']);

        return [$service->company_id, 'supplier_services'];
    }

    /** @return array{int,string} */
    private function compensate(User $actor, int $id, int $decisionId): array
    {
        abort_unless($actor->hasRole('oficial'), 403);
        $exception = DB::table('risk_decisions')->where(['id' => $id, 'kind' => 'excepcion', 'status' => 'vigente'])->lockForUpdate()->firstOrFail();
        abort_if($exception->expires_on && $exception->expires_on < today()->toDateString(), 409);
        $risk = OperationsPolicy::authorizeSource($actor, 'risks', $exception->risk_id, 'manage');
        $decision = ControlDecision::with('scope')->where('applicable', true)->findOrFail($decisionId);
        abort_unless($decision->scope->company_id === $risk->company_id && Coverage::visibleTo($actor, $decision->control_id, $risk->company_id), 404);

        return [$risk->company_id, 'risk_decisions'];
    }

    /** @param array<string,mixed> $data
     * @return array{int,string} */
    private function escalate(User $actor, int $id, array $data): array
    {
        abort_unless($actor->hasRole('oficial'), 403);
        $action = OperationsPolicy::authorizeSource($actor, 'actions', $id, 'manage');
        abort_if($action->progress >= 100 || $action->due_on >= today()->toDateString(), 409);
        if ($data['escalate']) {
            $target = User::findOrFail($data['recipient']);
            abort_unless($target->allows('view', 'actions', $id, $action->company_id), 404);
            Inbox::send($target->id, "operacion.accion.$id.$action->due_on", 'Se solicitó tu intervención en una acción vencida.', "/acciones?id=$id&panel=seguimiento");
        }

        return [$action->company_id, 'actions'];
    }

    /** @param array<string,mixed> $data
     * @return array{int,string} */
    private function lesson(User $actor, int $id, array $data): array
    {
        $operation = match ($data['origin']) {
            'incidents' => 'incidents.lesson',
            'actions' => 'actions.update',
            'audits' => 'audits.update',
            default => abort(404),
        };
        $origin = OperationsPolicy::authorizeSource($actor, $data['origin'], $id, 'manage', $operation);
        if (isset($data['prior'])) {
            $prior = OperationalEvent::where('kind', 'lesson')->findOrFail($data['prior']);
            abort_unless(OperationsPolicy::maySeeLesson($actor, $prior) && $prior->company_id === $origin->company_id, 404);
        }

        return [$origin->company_id, $data['origin']];
    }
}
