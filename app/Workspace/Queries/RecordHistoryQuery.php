<?php

namespace App\Workspace\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class RecordHistoryQuery
{
    public function __construct(private SearchQuery $search) {}

    /** @return array<string,mixed> */
    public function read(User $actor, string $source, int $id, int $company): array
    {
        // Los documentos tienen su propio historial de versiones y permisos de consulta.
        abort_if(in_array($source, ['documents', 'evidence_files'], true), 404);
        $ref = "$source:$id:$company";
        abort_unless(isset($this->search->references($actor, [$ref])[$ref]), 404);
        if ($source === 'controls') {
            $cells = Coverage::visibleCells(Coverage::matrix($actor, $company, null, ['control_id' => $id]));
            $history = $cells->where('control_id', $id)->where('company_id', $company)->flatMap(fn ($cell) => $cell['history']);
            $authors = DB::table('control_assessments as a')->leftJoin('users as u', 'a.author_id', '=', 'u.id')
                ->whereIn('a.id', $history->pluck('id'))->select('a.id', 'u.name')
                ->selectSub($this->positionsAtEvent($company), 'positions')->get()->keyBy('id');

            $entries = $history->sortByDesc('created_at')->values()->map(fn ($row) => [
                'event' => $row['implemented'] ? 'Implementado' : 'En proceso',
                'actor' => $authors->get($row['id'])?->name, 'created_at' => $row['created_at'],
                'actor_positions' => json_decode($authors->get($row['id'])->positions ?? '[]', true),
                'owner' => $row['owner_position_id'], 'previous_owner' => null, 'fallback' => $row['owner'],
                'version' => $row['version_id'], 'document' => $row['document_version_id'],
                'versions' => array_values(array_unique(array_filter([$row['version_id'], $row['document_version_id']]))),
            ])->all();

            return ['events' => $this->positionNames($entries)];
        }

        $type = $source === 'evidence_requests' ? 'evidence_request' : $source;
        $assessments = $source === 'risks' ? $this->assessments($actor, $id, $company) : collect();
        $events = DB::table('audit_events as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.result', 'ok')->where(function (Builder $query) use ($type, $id, $company, $assessments) {
                $query->where(fn ($q) => $q->where('a.object_type', $type)->where('a.object_id', (string) $id));
                if ($type === 'risks') {
                    $query->orWhere(fn ($q) => $q->where('a.object_type', 'risk_assessments')
                        ->whereIn('a.object_id', $assessments->keys())->where('a.event', 'riesgo.evaluado'))
                        ->orWhere(fn ($q) => $q->where('a.object_type', 'risk_decisions')
                            ->whereIn('a.object_id', DB::table('risk_decisions')->where('risk_id', $id)->selectRaw('id::text'))
                            ->whereIn('a.event', ['riesgo.decision', 'riesgo.excepcion', 'riesgo.vencida']));
                }
                if ($type === 'evidence_request') {
                    $query->orWhere(fn ($q) => $q->where('a.object_type', 'evidence_event')->where('a.event', 'evidence.extension.decide')
                        ->whereIn('a.object_id', DB::table('evidence_events')->where('request_id', $id)->selectRaw('id::text')))
                        ->orWhere(fn ($q) => $q->where('a.object_type', 'document_version')
                            ->whereIn('a.event', ['version.confirmed', 'evidence.approved', 'evidence.observed'])
                            ->whereIn('a.object_id', DocumentPolicy::versions()->where('doc.request_id', $id)
                                ->where('doc.company_id', $company)->where('v.company_id', $company)->select(DB::raw('v.id::text'))));
                }
            })->select('a.id', 'a.event', 'a.object_type', 'a.object_id', 'a.changes', 'a.created_at', 'u.name as actor')
            ->selectSub($this->positionsAtEvent($company), 'positions')
            ->orderBy('a.created_at')->orderBy('a.id')->get();

        $entries = [];
        $owner = null;
        foreach ($events as $event) {
            $change = json_decode($event->changes, true);
            $raci = $event->event === 'inventory.reassigned' && in_array($change['field'] ?? null, [
                'consulted_position_id', 'informed_position_id', 'inform_all_others', 'distribution',
            ], true);
            $assignment = $event->event === 'inventory.reassigned' && ! $raci;
            $custody = $assignment && ($change['field'] ?? null) === 'custodian_position_id';
            $previous = $assignment ? ($change['previous_id'] ?? null) : ($change['previous_owner_position_id'] ?? null);
            $position = $assignment ? ($change['new_id'] ?? null) : ($change['owner_position_id'] ?? null);
            if (! $custody && $position) {
                $owner = $position;
            }
            $assessment = $event->object_type === 'risk_assessments' ? $assessments->get($event->object_id) : null;
            $versions = $assessment->versions ?? ($change['versions'] ?? []);
            if ($event->object_type === 'document_version') {
                $versions = [(int) $event->object_id];
            }
            $entries[] = [
                'id' => $event->id, 'event' => $event->event, 'created_at' => $event->created_at,
                'actor' => $event->actor, 'actor_positions' => json_decode($event->positions ?? '[]', true),
                'previous_owner' => $previous, 'owner' => $custody ? $position : $owner,
                'effect' => $raci ? 'Responsabilidades RACI' : ($assessment->effect ?? $this->effect($event->event, $change)),
                'versions' => is_string($versions) ? json_decode($versions, true) : $versions,
            ];
        }

        return ['events' => $this->positionNames($this->withDownloads($actor, $company, array_reverse($entries)))];
    }

    /** Solo se tienen en cuenta las asignaciones vigentes en la empresa cuando se produjo el hecho. */
    private function positionsAtEvent(int $company): Builder
    {
        return DB::table('assignments as assignment')
            ->whereColumn('assignment.person_id', 'u.person_id')->where('assignment.company_id', $company)
            ->whereColumn('assignment.starts_at', '<=', 'a.created_at')
            ->where(fn ($q) => $q->whereNull('assignment.ends_at')->orWhereColumn('assignment.ends_at', '>', 'a.created_at'))
            ->selectRaw('json_agg(distinct assignment.position_id order by assignment.position_id)');
    }

    /** @return Collection<int,\stdClass> */
    private function assessments(User $actor, int $risk, int $company): Collection
    {
        $rows = DB::table('risk_assessments')->where('risk_id', $risk)
            ->where(fn ($q) => $q->where('kind', '!=', 'simulacion')->orWhere('user_id', $actor->id))
            ->get(['id', 'kind', 'score', 'support'])->keyBy('id');
        $visible = [];
        foreach ($rows as $row) {
            $row->effect = ($row->kind === 'simulacion' ? 'Simulación' : ucfirst($row->kind)).' · '.$row->score;
            $versions = [];
            foreach (json_decode($row->support, true) as $control => $ids) {
                $visible[$control] ??= $actor->allows('view', 'control', (int) $control, $company);
                if ($visible[$control]) {
                    $versions = array_merge($versions, $ids);
                }
            }
            $row->versions = $versions;
        }

        return $rows;
    }

    /** @param array<string,mixed> $change */
    private function effect(string $event, array $change): ?string
    {
        return match ($event) {
            'riesgo.decision' => ($change['kind'] ?? '') === 'excepcion' ? 'Excepción pendiente' : 'Aceptación vigente',
            'riesgo.excepcion' => 'Excepción '.($change['status'] ?? ''),
            'accion.avance' => isset($change['progress']) ? 'Avance del '.$change['progress'].' %' : null,
            'inventory.reassigned' => ($change['field'] ?? null) === 'custodian_position_id' ? 'Custodia' : 'Propiedad',
            'registro.seguimiento' => ucfirst(str_replace('_', ' ', $change['status'] ?? '')),
            'evidence.extension.decide' => ($change['approved'] ?? false) ? 'Prórroga aprobada' : 'Prórroga rechazada',
            'riesgo.titulo', 'accion.titulo', 'incidente.titulo', 'auditoria.titulo' => isset($change['previous_name'], $change['name'])
                ? $change['previous_name'].' → '.$change['name'] : null,
            default => null,
        };
    }

    /**
     * @param  list<array<string,mixed>>  $entries
     * @return list<array<string,mixed>>
     */
    private function withDownloads(User $actor, int $company, array $entries): array
    {
        $ids = collect($entries)->pluck('versions')->flatten()->unique();
        $files = $ids->isEmpty() ? [] : DocumentPolicy::versions()->whereIn('v.id', $ids)
            ->where('v.company_id', $company)->where('doc.company_id', $company)->get()
            ->filter(fn ($file) => DocumentPolicy::download($actor, $file))->pluck('id')->all();
        foreach ($entries as $i => $entry) {
            $entries[$i]['versions'] = array_values(array_unique(array_intersect($entry['versions'], $files)));
        }

        return $entries;
    }

    /**
     * @param  array<int,array<string,mixed>>  $entries
     * @return list<array<string,mixed>>
     */
    private function positionNames(array $entries): array
    {
        $positions = collect($entries)->flatMap(fn ($row) => [$row['owner'], $row['previous_owner'], ...$row['actor_positions']])->filter()->unique();
        $names = DB::table('positions')->whereIn('id', $positions)->pluck('name', 'id')->all();
        $renames = DB::table('audit_events')->where('object_type', 'positions')->where('event', 'catalog.updated')
            ->whereIn('object_id', $positions)->where('result', 'ok')->orderByDesc('created_at')->orderByDesc('id')
            ->get(['id', 'created_at', 'object_id', DB::raw("changes->'before'->>'name' as previous")]);
        $result = [];
        $index = 0;
        // Al retroceder por la bitácora, recuperar el nombre anterior de cada cargo renombrado.
        foreach ($entries as $entry) {
            while (($rename = $renames->get($index)) && [$rename->created_at, $rename->id] > [$entry['created_at'], $entry['id'] ?? PHP_INT_MAX]) {
                $names[$rename->object_id] = $rename->previous;
                $index++;
            }
            $entry['actor_positions'] = array_values(array_intersect_key($names, array_flip($entry['actor_positions'])));
            sort($entry['actor_positions']);
            $entry['owner'] = $names[$entry['owner']] ?? $entry['fallback'] ?? null;
            $entry['previous_owner'] = $names[$entry['previous_owner']] ?? null;
            unset($entry['id'], $entry['fallback']);
            $result[] = $entry;
        }

        return $result;
    }
}
