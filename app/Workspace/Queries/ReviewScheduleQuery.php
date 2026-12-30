<?php

namespace App\Workspace\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Workspace\Models\OperationalEvent;
use App\Workspace\Models\SupplierService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ReviewScheduleQuery
{
    /** @param list<string> $kinds
     * @return list<array<string,mixed>> */
    public function history(User $actor, string $source, int $id, array $kinds): array
    {
        $events = OperationalEvent::with('author:id,name')->where(['source' => $source, 'source_id' => $id])
            ->whereIn('kind', $kinds)->orderByDesc('id')->get();
        $allowed = DocumentPolicy::permitted($actor, $events->pluck('version_id'));
        $entries = [];
        foreach ($events as $event) {
            $entries[] = [
                'kind' => $event->kind, 'author' => $event->author?->name, 'date' => $event->created_at,
                'next' => $event->next_on, 'version' => isset($allowed[$event->version_id]) && ($source !== 'actions' || $actor->allows('view', 'actions', $id, $event->company_id, 'actions.file')) ? $event->version_id : null,
                'action' => $event->action_id && $actor->allows('view', 'actions', $event->action_id, $event->company_id) ? $event->action_id : null,
                ...$event->details,
            ];
        }

        return $entries;
    }

    /** @return list<array<string,mixed>> */
    public function services(User $actor, ?int $id = null): array
    {
        $rows = [];
        $today = today()->toDateString();
        foreach (SupplierService::visible($actor)->join('suppliers as p', 'p.id', 'supplier_services.supplier_id')
            ->when($id !== null, fn ($q) => $q->where('supplier_services.id', $id))
            ->selectRaw('supplier_services.*, coalesce(p.trade_name,p.legal_name,p.name) as provider')->get() as $service) {
            $history = $this->history($actor, 'supplier_services', $service->id, ['supplier']);
            $active = (! $service->starts_on || $service->starts_on <= $today) && (! $service->ends_on || $service->ends_on >= $today);
            $interval = match (mb_strtolower((string) $service->criticality)) {
                'alta','crítica','critica','high' => 90,'media','medium' => 180,default => 365
            };
            $next = $history[0]['next'] ?? ($service->starts_on ? Carbon::parse($service->starts_on)->addDays($interval)->toDateString() : $today);
            $rows[] = ['id' => $service->id, 'company_id' => $service->company_id, 'name' => $service->getAttribute('provider').' · '.$service->service,
                'supplier_id' => $service->supplier_id, 'owner' => $service->owner_position_id, 'active' => $active, 'next' => $active ? min($next, $service->ends_on ?? $next) : null,
                'events' => $history, 'editable' => $active && $actor->allows('manage', 'inventory', null, $service->company_id, 'services.review')];
        }

        return $rows;
    }

    /** @param Collection<int,covariant array<string,mixed>> $cells
     * @return list<array<string,mixed>> */
    public function exceptions(Collection $cells, ?int $risk = null, ?int $decision = null): array
    {
        $rows = [];
        $byId = $cells->keyBy('id');
        foreach (DB::table('risk_decisions as d')->join('risks as r', 'r.id', 'd.risk_id')
            ->where('d.kind', 'excepcion')->where('d.status', 'vigente')
            ->when($risk !== null, fn ($q) => $q->where('d.risk_id', $risk))
            ->when($decision !== null, fn ($q) => $q->whereIn('r.company_id', $cells->pluck('company_id')))
            ->get(['d.id', 'd.risk_id', 'r.company_id', 'r.name', 'r.owner_position_id', 'd.conditions', 'd.limits', 'd.compensation', 'd.review_on', 'd.expires_on']) as $row) {
            $event = OperationalEvent::where(['source' => 'risk_decisions', 'source_id' => $row->id])->latest('id')->first();
            $control = $event ? $byId->get($event->details['control']) : null;
            if ($decision !== null && ($control['id'] ?? null) !== $decision) {
                continue;
            }
            $rows[] = [...(array) $row, 'control' => $control['code'] ?? null, 'owner' => $control['owner'] ?? null, 'documents' => $control['documents'] ?? [],
                'unverified' => ! ($control['verified'] ?? false),
                'review' => ! ($control['verified'] ?? false) || min($row->review_on, $row->expires_on ?? $row->review_on) <= today()->addDays(7)->toDateString()];
        }

        return $rows;
    }

    /** @return iterable<array{key:string, title:string, message:string, due_on:string, url:string}> */
    public function pending(User $actor): iterable
    {
        if (! $actor->enabled() || ! $actor->hasRole('oficial')) {
            return;
        }
        $cells = Coverage::visibleCells(Coverage::matrix($actor));
        foreach ($this->exceptions($cells) as $row) {
            if ($row['review']) {
                $reason = $row['unverified'] ? 'respaldo' : 'plazo';
                yield [
                    'key' => 'operacion.excepcion.'.$row['id'].'.'.$row['review_on'].'.'.$reason,
                    'title' => 'Excepción · '.$row['name'],
                    'message' => $row['unverified'] ? 'Verifica el respaldo del control compensatorio de una excepción.' : 'Revisa la vigencia de una excepción.',
                    'due_on' => min($row['review_on'], $row['expires_on'] ?? $row['review_on']),
                    'url' => "/riesgos?id={$row['risk_id']}&excepcion={$row['id']}",
                ];
            }
        }
        foreach ($this->services($actor) as $row) {
            if ($row['active'] && $row['next'] <= today()->addDays(7)->toDateString()) {
                yield [
                    'key' => 'operacion.proveedor.'.$row['id'].'.'.$row['next'],
                    'title' => 'Reevaluación · '.$row['name'],
                    'message' => 'Reevaluación de servicio próxima o pendiente.',
                    'due_on' => $row['next'],
                    'url' => "/inventario?tab=suppliers&proveedor={$row['supplier_id']}&reevaluar={$row['id']}",
                ];
            }
        }
        foreach ($this->campaigns(includeItems: false) as $campaign) {
            if ($campaign->next_on <= today()->toDateString()) {
                yield [
                    'key' => "operacion.accesos.$campaign->id",
                    'title' => 'Revisión de accesos · '.$campaign->name,
                    'message' => 'Corresponde iniciar una nueva revisión de permisos.',
                    'due_on' => $campaign->next_on,
                    'url' => "/accesos?campana=$campaign->id",
                ];
            }
        }
    }

    /** @return list<object> */
    public function campaigns(?int $id = null, bool $includeItems = true): array
    {
        $campaigns = DB::table('access_campaigns')->when($id !== null, fn ($q) => $q->where('id', $id))->orderByDesc('id')->get(['id', 'name', 'next_on']);
        if (! $includeItems) {
            return $campaigns->all();
        }
        foreach ($campaigns as $campaign) {
            $campaign->items = DB::table('access_checks as c')->join('users as u', 'u.id', 'c.user_id')
                ->where('campaign_id', $campaign->id)->orderBy('c.id')->get(['c.grant_id', 'c.user_id', 'u.name', 'c.committee_id', 'c.proposal', 'c.snapshot', 'c.reason', 'c.decision', 'c.decided_at', 'c.checked_at', 'c.decided_by', 'c.checked_by'])
                ->each(function ($item) {
                    $item->snapshot = json_decode($item->snapshot, true);
                });
        }

        return $campaigns->all();
    }
}
