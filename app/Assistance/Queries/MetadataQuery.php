<?php

namespace App\Assistance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Extension\Policies\ChangePolicy;
use App\Extension\Policies\ContinuityPolicy;
use App\Extension\Policies\PrivacyPolicy;
use App\Extension\Policies\TrainingPolicy;
use App\Identity\Policies\AccessPolicy;
use App\Mcp\Queries\ConsultationQuery;
use App\Models\User;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Inbox;
use App\Workspace\Models\SupplierService;
use App\Workspace\Policies\OperationsPolicy;
use App\Workspace\Queries\CommunicationQuery;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class MetadataQuery
{
    public const MODULES = ['documents', 'evidence', 'controls', 'maturity', 'legal', 'risks', 'actions', 'audits', 'incidents',
        'diligence', 'exchange', 'communication', 'audit_events', 'dashboard', 'inbox', 'positions', 'committee', 'companies', 'connections', 'access',
        'cuts', 'intake', 'operations', 'campaigns', 'benchmarks', 'controls_catalog', 'suppliers', 'clients', 'supplier_services', 'continuity', 'training', 'changes', 'privacy', ...AccessPolicy::INVENTORY_TYPES];

    public function __construct(private ConsultationQuery $consultation) {}

    /** @param array<string,mixed> $args
     * @param  list<string>  $classes
     * @return array<string,mixed>
     */
    public function read(User $actor, array $args, array $classes): array
    {
        $module = $args['module'];
        $company = $args['company'] ?? null;
        $after = $args['after'] ?? 0;
        $limit = $args['limit'] ?? 20;
        if (! in_array('restricted', $classes, true) && $module !== 'documents') {
            abort(403);
        }
        if (in_array($module, ['controls', 'maturity', 'risks'], true)) {
            $page = $this->consultation->read($actor, $module, $company, $after, $limit);
            $page['items'] = array_map(fn ($row) => Arr::except($row, ['name', 'title']), $page['items']);

            return $page;
        }
        $global = in_array($module, ['positions', 'committee', 'audit_events', 'inbox', 'connections', 'campaigns', 'controls_catalog'], true);
        if ($global && $company) {
            return ['items' => [], 'next_after' => null];
        }
        if (in_array($module, ['suppliers', 'clients'], true)) {
            $field = $module === 'suppliers' ? 'supplier_id' : 'client_id';
            $links = InventoryQuery::visible($actor, $module === 'suppliers' ? 'contracts' : 'integrations')->when($company, fn ($q) => $q->where('company_id', $company))->select($field);
            if ($module === 'suppliers') {
                $links->union(SupplierService::visible($actor)->when($company, fn ($q) => $q->where('company_id', $company))->select('supplier_id')->toBase());
            }
            $scope = DB::table($module)->when($company || ! $actor->allows('view', 'inventory'), fn ($q) => $q->whereIn('id', $links));
            $ids = $scope->where('id', '>', $after)->orderBy('id')->limit($limit + 1)->pluck('id');

            return ['items' => $ids->take($limit)->map(fn ($id) => ['id' => $id, 'company_id' => $company, 'scope' => 'corporate'])->all(), 'next_after' => $ids->count() > $limit ? $ids[$limit - 1] : null];
        }
        $q = match ($module) {
            'operations' => DB::table('operational_events')->select('id', 'company_id', 'source', 'source_id', 'kind', 'next_on', 'action_id'),
            'campaigns' => DB::table('access_campaigns')->when(! OperationsPolicy::mayReview($actor), fn ($q) => $q->whereRaw('false'))->select('id', 'next_on'),
            'controls_catalog' => DB::table('controls')->when(! $actor->allows('view', 'control'), fn ($q) => $q->whereRaw('false'))->select('id', 'code'),
            'benchmarks' => DB::table('benchmarks as b')->joinSub(InventoryQuery::visible($actor, 'assets'), 'a', 'a.id', 'b.asset_id')->select('b.id', 'a.company_id', 'b.tested_on', 'b.result'),
            'documents' => DocumentPolicy::current()->whereColumn('v.company_id', 'doc.company_id')
                ->whereIn(DB::raw("coalesce(v.classification,'restricted')"), $classes),
            'evidence' => EvidencePolicy::visibleTo($actor)->select(['r.id', 'r.company_id', 'r.status', 'r.due_on']),
            'legal' => DB::query()->fromSub(DB::table('legal_obligations as l')
                ->leftJoin('control_decisions as d', 'd.id', 'l.decision_id')
                ->leftJoin('control_scopes as s', 's.id', 'd.scope_id')
                ->whereNull('l.withdrawn_at')
                ->select('l.id', DB::raw('coalesce(l.company_id, s.company_id) as company_id'), 'l.status', 'l.valid_from', 'l.valid_until'), 'laws')
                ->whereIn('company_id', Scope::companies($actor, 'control', 'view', 'legal.view')->pluck('id')),
            'cuts' => Scope::restrict(DB::table('review_cuts as c')->join('audits as a', 'a.id', 'c.audit_id'), $actor, 'audits', 'a.id', 'a.company_id')->select('c.id', 'a.company_id', 'c.date'),
            'diligence' => $this->scoped($actor, 'diligence_questionnaires', 'diligence', ['period_from', 'period_until', 'reviewed_at']),
            'intake' => DB::table('intake_batches')->where('user_id', $actor->id)->whereIn('company_id', Scope::companies($actor, 'exchange', 'manage')->pluck('id'))->select('id', 'company_id', 'revision'),
            'exchange' => DB::table('exchange_batches')->where('user_id', $actor->id)->whereIn('company_id', Scope::companies($actor, 'exchange', 'manage')->pluck('id'))->whereIn('company_id', Scope::companies($actor, 'actions', 'manage')->pluck('id'))->select('id', 'company_id', 'created_at'),
            'communication' => $this->scoped($actor, 'discussion_entries', 'communication', ['kind', 'resource', 'object_id'])->when(! $actor->hasRole('oficial'), fn ($q) => $q->where('kind', '!=', 'private')),
            'dashboard' => $this->scoped($actor, 'indicators', 'dashboard', ['kind', 'direction']),
            'actions' => $this->scoped($actor, 'actions', 'actions', ['progress', 'due_on']),
            'incidents' => $this->scoped($actor, 'incidents', 'incidents', ['status', 'occurred_at']),
            'audits' => DB::table('audits')->select('id', 'company_id', 'starts_on', 'ends_on'),
            'access' => DB::table('privilege_requests')->where('user_id', $actor->id)->select('id', 'company_id', 'status'),
            'companies' => DB::table('companies')->whereIn('id', Scope::companies($actor, 'dashboard')->pluck('id'))->select('id', 'id as company_id', 'country'),
            'audit_events' => DB::table('audit_events')->when(! $actor->allows('view', 'audit_events'), fn ($q) => $q->whereRaw('false'))->select('id', 'created_at', 'result'),
            'inbox' => Inbox::visible($actor)->select('id', 'read_at'),
            'positions' => DB::table('positions')->when(! app(AccessPolicy::class)->administer($actor), fn ($q) => $q->whereRaw('false'))->select('id', 'revision'),
            'committee' => DB::table('committee_meetings')->when(! $actor->hasAnyRole(['oficial', 'comite']), fn ($q) => $q->whereRaw('false'))->select('id', 'starts_at'),
            'connections' => DB::table('local_sessions')->where('user_id', $actor->id)->select('id', 'expires_at', 'revoked_at'),
            'supplier_services' => SupplierService::visible($actor)->toBase()->select('id', 'company_id', 'revision', 'starts_on', 'ends_on'),
            'continuity' => ContinuityPolicy::visible($actor)->toBase()->select('id', 'company_id', 'version'),
            'training' => TrainingPolicy::visible($actor)->toBase()->select('id', 'company_id', 'version'),
            'changes' => ChangePolicy::visible($actor)->toBase()->select('id', 'company_id', 'version', 'status'),
            'privacy' => PrivacyPolicy::visible($actor)->toBase()->select('id', 'company_id', 'version'),
            default => InventoryQuery::visible($actor, $module)->select('id', 'company_id', 'updated_at'),
        };
        $id = match ($module) {
            'documents' => 'v.id','evidence' => 'r.id','cuts' => 'c.id','benchmarks' => 'b.id',default => 'id'
        };
        $scope = match ($module) {
            'documents' => 'v.company_id','evidence' => 'r.company_id','cuts','benchmarks' => 'a.company_id','companies' => 'id',default => 'company_id'
        };
        $items = $q->where($id, '>', $after)->when($company, fn ($builder) => $builder->where($scope, $company))
            ->lazyById(80, $id, 'id')->filter(fn ($row) => match ($module) {
                'benchmarks' => $actor->allows('view', 'control', null, $row->company_id),
                'operations' => match ($row->source) {
                    'supplier_services' => SupplierService::visible($actor)->whereKey($row->source_id)->where('company_id', $row->company_id)->exists(),
                    'risks','actions','audits','incidents' => $actor->allows('view', $row->source, $row->source_id, $row->company_id) && (! $row->action_id || $actor->allows('view', 'actions', $row->action_id, $row->company_id)),
                    default => $actor->hasRole('oficial'),
                },
                'documents' => DocumentPolicy::download($actor, $row),
                'communication' => CommunicationQuery::hasTopic($actor, $row->company_id, $row->resource, $row->object_id),
                'audits' => app(RiskPolicy::class)->view($actor, 'audits', $row),
                default => true,
            })->take($limit + 1)->map(function ($row) use ($module) {
                return $module === 'documents' ? Arr::only((array) $row, ['id', 'company_id', 'number', 'classification', 'valid_from', 'valid_until']) : Arr::except((array) $row, ['resource', 'object_id', 'source', 'source_id', 'action_id']);
            })->values()->collect();

        return ['items' => $items->take($limit)->all(), 'next_after' => $items->count() > $limit ? $items[$limit - 1]['id'] : null];
    }

    /** @param list<string> $fields */
    private function scoped(User $actor, string $table, string $resource, array $fields): Builder
    {
        return Scope::restrict(DB::table($table), $actor, $resource, $table.'.id', $table.'.company_id')->select(['id', 'company_id', ...$fields]);
    }
}
