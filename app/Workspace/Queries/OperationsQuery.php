<?php

namespace App\Workspace\Queries;

use App\Compliance\Models\ControlMeasureRun;
use App\Compliance\Queries\ControlMeasureQuery;
use App\Compliance\Queries\Coverage;
use App\Diligence\Services\Backing;
use App\Diligence\Services\QuestionnaireAssistant;
use App\Identity\Models\Company;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Actions\RecertifyAccess;
use App\Workspace\Models\OperationalEvent;
use App\Workspace\Policies\OperationsPolicy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class OperationsQuery
{
    public function __construct(private RelationshipQuery $graph, private ReviewScheduleQuery $schedule, private QuestionnaireAssistant $assistant) {}

    /** @return array<string,mixed> */
    public function context(User $actor, string $kind, int $id, string $source = ''): array
    {
        $data = match ($kind) {
            'impacto' => $this->impact($actor, "$source:$id"),
            'prueba' => $this->test($actor, $id),
            'acciones' => $this->action($actor, $id),
            'riesgos' => $this->exceptions($actor, $id),
            'control' => $this->controlExceptions($actor, $id),
            'incidentes', 'auditorias' => $this->lessons($actor, $kind === 'incidentes' ? 'incidents' : 'audits', $id),
            'servicio' => $this->service($actor, $id),
            'campanas' => $this->campaigns($actor, $id),
            'pregunta' => ['suggestions' => $this->assistant->visible($actor, $id)],
            default => abort(404),
        };
        Audit::record('operations.read', $kind, $id);

        return $data;
    }

    /** @return array<string,mixed> */
    public function impact(User $actor, string $origin): array
    {
        $controls = Coverage::matrix($actor);
        ['nodes' => $nodes, 'edges' => $edges] = $this->graph->read($actor, $controls);
        abort_unless(isset($nodes[$origin]), 404);
        foreach (DB::table('corrective_runs as link')->join('control_measure_runs as r', 'r.id', 'link.run_id')
            ->join('control_measures as m', 'm.id', 'r.measure_id')->get(['r.decision_id', 'link.action_id', 'm.name']) as $link) {
            $from = 'decision:'.$link->decision_id;
            $to = 'actions:'.$link->action_id;
            if (isset($nodes[$from], $nodes[$to])) {
                $edges[] = ['source' => $from, 'target' => $to, 'reason' => 'Corrección · '.$link->name];
            }
        }
        $adjacent = [];
        foreach ($edges as $edge) {
            $adjacent[$edge['source']][] = $edge['target'];
            $adjacent[$edge['target']][] = $edge['source'];
        }
        $queue = [$origin];
        $seen = [$origin => true];
        for ($index = 0; $index < count($queue); $index++) {
            foreach ($adjacent[$queue[$index]] ?? [] as $key) {
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $queue[] = $key;
                }
            }
        }
        $nodes = array_intersect_key($nodes, $seen);
        $edges = array_values(array_filter($edges, fn ($edge) => isset($seen[$edge['source']], $seen[$edge['target']])));

        return ['nodes' => $nodes, 'edges' => $edges, 'origin' => $origin,
            'companies' => Company::whereKey(array_values(array_unique(array_filter(array_column($nodes, 'company_id')))))->get(['id', 'name'])];
    }

    /** @return array<string,mixed> */
    private function test(User $actor, int $id): array
    {
        $run = ControlMeasureRun::findOrFail($id);
        $cells = Coverage::visibleCells(Coverage::matrix($actor))->where('id', $run->decision_id);
        $cell = $cells->first();
        abort_unless($cell && $run->approved && in_array('fail', $run->results, true), 404);
        $action = DB::table('corrective_runs')->where('run_id', $id)->value('action_id');
        $company = $cell['company_id'];
        abort_if($action && ! $actor->allows('view', 'actions', $action, $company), 404);
        foreach (ControlMeasureQuery::forControls($actor, $cells, today()->toDateString()) as $measure) {
            foreach ($measure['applications'] as $application) {
                foreach ($application['runs'] as $visible) {
                    if ($visible['id'] !== $id) {
                        continue;
                    }
                    $create = ! $action && $actor->allows('manage', 'actions', null, $company, 'actions.create');
                    $options = $action ? [] : $this->actions($actor, $company, true);
                    $editable = $action ? in_array(true, $this->correctionPermissions($actor, $action, $company), true) : $create || count($options);
                    $steps = array_values(array_filter($measure['steps'], fn ($i) => $run->results[$i] === 'fail', ARRAY_FILTER_USE_KEY));
                    $events = $action ? $this->schedule->history($actor, 'actions', $action, ['cause', 'executed', 'effective', 'reopened']) : [];
                    $failure = ['id' => $id, 'name' => $measure['name'], 'company_id' => $company, 'control' => $cell['code'],
                        'steps' => $steps, 'date' => $visible['performed_on'], 'period' => $cell['period_from'].' – '.$cell['period_until'],
                        'version' => $visible['version_id'], 'action_id' => $action, 'state' => $this->state($events), 'events' => $events, 'editable' => $editable, 'can' => ['create' => $create]];

                    return ['failures' => [$failure], 'positions' => $create ? Position::options() : [],
                        'actions' => $options];
                }
            }
        }

        abort(404);
    }

    /** @param list<array<string,mixed>> $events */
    private function state(array $events): string
    {
        foreach ($events as $entry) {
            if ($entry['kind'] !== 'cause') {
                return $entry['kind'];
            }
        }

        return 'pending';
    }

    /** @return array<string,bool> */
    private function correctionPermissions(User $actor, int $id, int $company): array
    {
        $can = fn (string $operation) => $actor->allows('manage', 'actions', $id, $company, "actions.$operation");
        $proof = $can('proof');
        $independent = $can('verify') && ! OperationalEvent::where(['source' => 'actions', 'source_id' => $id, 'kind' => 'executed', 'author_id' => $actor->id])->exists();

        return [
            'causa' => $proof && $can('cause'),
            'ejecutar' => $proof && $can('progress'),
            'verificar' => $independent,
            'close' => $independent && $can('close'),
        ];
    }

    /** @return array<string,mixed> */
    private function action(User $actor, int $id): array
    {
        $row = OperationsPolicy::authorizeSource($actor, 'actions', $id);
        $officer = $actor->hasRole('oficial');
        $editable = false;
        $corrections = [];
        if (DB::table('corrective_runs')->where('action_id', $id)->exists()) {
            $can = $this->correctionPermissions($actor, $id, $row->company_id);
            $editable = in_array(true, $can, true);
            $events = $this->schedule->history($actor, 'actions', $id, ['cause', 'executed', 'effective', 'reopened']);
            $corrections[] = ['id' => $id, 'company_id' => $row->company_id, 'name' => $row->name, 'action_id' => $id,
                'events' => $events, 'state' => $this->state($events), 'editable' => $editable, 'can' => $can];
        }
        $overdue = [];
        if ($officer && $row->progress < 100 && $row->due_on < today()->toDateString()) {
            $overdue[] = ['id' => $id, 'name' => $row->name, 'due_on' => $row->due_on,
                'events' => $this->schedule->history($actor, 'actions', $id, ['escalation'])];
        }
        $recipients = $overdue ? User::query()->whereKey(Scope::actors()->pluck('id'))->orderBy('name')->get()->filter(
            fn (User $user) => $user->allows('view', 'actions', $id, $row->company_id),
        )->values()->map->only(['id', 'name']) : [];

        return $this->lessons($actor, 'actions', $id, $row) + [
            'officer' => $officer, 'failures' => $corrections, 'overdue' => $overdue, 'recipients' => $recipients,
            'proofs' => $corrections && $editable ? [$row->company_id => Backing::versions($actor, $row->company_id)] : [],
        ];
    }

    /** @return array<string,mixed> */
    private function lessons(User $actor, string $source, int $id, ?object $row = null): array
    {
        $row ??= OperationsPolicy::authorizeSource($actor, $source, $id);
        $manage = $actor->allows('manage', $source, $id, $row->company_id, $source === 'incidents' ? 'incidents.lesson' : "$source.update");
        $sameCompany = OperationalEvent::where(['kind' => 'lesson', 'company_id' => $row->company_id])
            ->with('author:id,name')->latest('id')->get()->filter(fn ($event) => OperationsPolicy::maySeeLesson($actor, $event));
        $lessons = $sameCompany->where('source', $source)->where('source_id', $id)->map(function ($event) use ($sameCompany) {
            $details = $event->details;
            if (isset($details['prior']) && ! $sameCompany->contains('id', $details['prior'])) {
                unset($details['prior']);
            }

            return ['id' => $event->id, 'action' => $event->action_id, 'author' => $event->author?->name, ...$details];
        })->values();

        return ['lessons' => $lessons, 'manage' => $manage, 'actions' => $manage ? $this->actions($actor, $row->company_id) : [],
            'prior' => $manage ? $sameCompany->map(fn ($event) => ['id' => $event->id, 'name' => $event->details['recommendation']])->values() : []];
    }

    /** @return array<string,mixed> */
    private function exceptions(User $actor, int $id): array
    {
        $row = OperationsPolicy::authorizeSource($actor, 'risks', $id);
        $officer = $actor->hasRole('oficial');
        $cells = $officer ? Coverage::visibleCells(Coverage::matrix($actor, $row->company_id)) : collect();

        return ['officer' => $officer, 'exceptions' => $officer ? $this->schedule->exceptions($cells, $id) : [],
            'decisions' => $this->decisionOptions($cells)];
    }

    /** @return array<string,mixed> */
    private function controlExceptions(User $actor, int $id): array
    {
        $cells = Coverage::visibleCells(Coverage::matrix($actor));
        $cell = $cells->firstWhere('id', $id);
        abort_unless($cell !== null, 404);
        $officer = $actor->hasRole('oficial');
        $scoped = $cells->where('company_id', $cell['company_id']);

        return ['officer' => $officer, 'exceptions' => $officer ? $this->schedule->exceptions($scoped, decision: $id) : [],
            'decisions' => $officer ? $this->decisionOptions($scoped) : []];
    }

    /** @param Collection<int, covariant array<string,mixed>> $cells
     * @return Collection<int, array{id:int, company:int, name:string}>
     */
    private function decisionOptions(Collection $cells): Collection
    {
        return $cells->where('applicable', true)->map(fn ($cell) => ['id' => (int) $cell['id'], 'company' => (int) $cell['company_id'],
            'name' => $cell['code'].' · '.$cell['service']])->values();
    }

    /** @return array<string,mixed> */
    private function service(User $actor, int $id): array
    {
        $service = $this->schedule->services($actor, $id)[0] ?? abort(404);
        $company = $service['company_id'];

        return ['services' => [$service], 'companies' => Company::whereKey($company)->get(['id', 'name']),
            'proofs' => $service['editable'] ? [$company => Backing::versions($actor, $company)] : [],
            'actions' => $service['editable'] ? $this->actions($actor, $company) : []];
    }

    /** @return array<string,mixed> */
    private function campaigns(User $actor, int $id): array
    {
        abort_unless(OperationsPolicy::mayReview($actor), 403);

        $campaigns = $this->schedule->campaigns($id ?: null);
        $officers = User::role('oficial')->pluck('id')->flip();
        foreach ($campaigns as $campaign) {
            foreach ($campaign->items as $item) {
                $item->officer = $officers->has($item->user_id);
                $item->remaining = $item->decision === 'revoke' && ! $item->checked_at
                    ? RecertifyAccess::remaining(User::findOrFail($item->user_id), $item->snapshot) : [];
            }
        }

        return ['officer' => true, 'campaigns' => $campaigns];
    }

    /** @return Collection<int, \stdClass> */
    private function actions(User $actor, int $company, bool $manage = false): Collection
    {
        return Scope::restrict(DB::table('actions')->where('company_id', $company), $actor, 'actions', 'id', 'company_id')
            ->when($manage, fn ($query) => $query->where('progress', '<', 100))->orderBy('name')->get(['id', 'name', 'company_id as company'])
            ->filter(fn ($action) => ! $manage || $actor->allows('manage', 'actions', $action->id, $company, 'actions.link'))->values();
    }
}
