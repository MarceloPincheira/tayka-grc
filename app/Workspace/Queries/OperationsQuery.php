<?php

namespace App\Workspace\Queries;

use App\Compliance\Queries\ControlMeasureQuery;
use App\Compliance\Queries\Coverage;
use App\Diligence\Services\Backing;
use App\Diligence\Services\QuestionnaireAssistant;
use App\Identity\Models\Company;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Models\OperationalEvent;
use App\Workspace\Policies\OperationsPolicy;
use Illuminate\Support\Facades\DB;

final class OperationsQuery
{
    public function __construct(private RelationshipQuery $graph, private ReviewScheduleQuery $schedule, private QuestionnaireAssistant $assistant) {}

    /** @return array<string,mixed> */
    public function read(User $actor): array
    {
        $controls = Coverage::matrix($actor);
        $cells = Coverage::visibleCells($controls);
        ['nodes' => $nodes,'edges' => $edges] = $this->graph->read($actor, $controls);
        $officer = $actor->hasRole('oficial');
        $services = $this->schedule->services($actor);
        $companies = Company::whereKey(array_unique(array_filter([...array_column($nodes, 'company_id'), ...array_column($services, 'company_id')])))
            ->orderBy('name')->get(['id', 'name']);
        $failures = [];
        $links = DB::table('corrective_runs')->pluck('action_id', 'run_id');
        foreach (ControlMeasureQuery::forControls($actor, $cells, today()->toDateString()) as $measure) {
            foreach ($measure['applications'] as $application) {
                $cell = $cells->firstWhere('id', $application['decision_id']);
                foreach ($application['runs'] as $run) {
                    if (! $run['approved'] || ! in_array('fail', $run['results'], true)) {
                        continue;
                    }
                    $action = $links->get($run['id']);
                    if ($action && ! isset($nodes["actions:$action"])) {
                        continue;
                    }
                    $events = $action ? $this->schedule->history($actor, 'actions', $action, ['cause', 'executed', 'effective', 'reopened']) : [];
                    $state = 'pending';
                    foreach ($events as $entry) {
                        if ($entry['kind'] !== 'cause') {
                            $state = $entry['kind'];
                            break;
                        }
                    }
                    $failures[] = [
                        'id' => $run['id'], 'name' => $measure['name'], 'company_id' => $cell['company_id'], 'control' => $cell['code'],
                        'steps' => array_values(array_filter($measure['steps'], fn ($i) => $run['results'][$i] === 'fail', ARRAY_FILTER_USE_KEY)),
                        'date' => $run['performed_on'], 'period' => $cell['period_from'].' – '.$cell['period_until'], 'version' => $run['version_id'],
                        'action_id' => $action, 'state' => $state, 'events' => $events, 'editable' => $actor->allows('manage', 'actions', $action, $cell['company_id']),
                    ];
                    if ($action) {
                        $edges[] = ['source' => 'decision:'.$cell['id'], 'target' => 'actions:'.$action, 'reason' => 'Corrección · '.$measure['name']];
                    }
                }
            }
        }
        $overdue = [];
        if ($officer) {
            foreach (DB::table('actions')->where('progress', '<', 100)->whereDate('due_on', '<', today())->get(['id', 'name', 'due_on', 'company_id']) as $action) {
                $action->events = $this->schedule->history($actor, 'actions', $action->id, ['escalation']);
                $overdue[] = $action;
            }
        }
        $lessons = OperationalEvent::where('kind', 'lesson')->with('author:id,name')->latest('id')->get()
            ->filter(fn ($event) => isset($nodes[$event->source.':'.$event->source_id]) && OperationsPolicy::maySeeLesson($actor, $event));
        $lessons = $lessons->map(function ($event) use ($lessons) {
            $details = $event->details;
            if (isset($details['prior']) && ! $lessons->contains('id', $details['prior'])) {
                unset($details['prior']);
            }

            return ['id' => $event->id, 'origin' => $event->source.':'.$event->source_id, 'author' => $event->author?->name,
                'action' => $event->action_id, 'company' => $event->company_id, ...$details];
        })->values();
        $proofs = [];
        foreach ($companies as $company) {
            if ($actor->allows('manage', 'inventory', null, $company->id) || $actor->allows('manage', 'actions', null, $company->id)) {
                $proofs[$company->id] = Backing::versions($actor, $company->id);
            }
        }
        Audit::record('operations.read', 'workspace', 'overview');

        return compact('nodes', 'edges', 'companies', 'failures', 'services', 'overdue', 'lessons', 'officer', 'proofs') + [
            'positions' => collect($failures)->contains('editable', true) ? Position::options() : [],
            'suggestions' => $this->assistant->visible($actor),
            'recipients' => $officer ? Scope::actors() : [],
            'exceptions' => $officer ? $this->schedule->exceptions($cells) : [],
            'campaigns' => OperationsPolicy::mayReview($actor) ? $this->schedule->campaigns() : [],
            'decisions' => $officer ? $cells->where('applicable', true)->map(fn ($c) => ['id' => $c['id'], 'company' => $c['company_id'], 'name' => $c['code'].' · '.$c['service']])->values() : [],
        ];
    }
}
