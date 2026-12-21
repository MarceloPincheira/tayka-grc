<?php

namespace App\Compliance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Coverage
{
    private const OWNER = "coalesce(p.name, 'Cargo pendiente') as owner";

    public static function decisions(): Builder
    {
        return DB::table('control_decisions as d')
            ->join('control_scopes as s', 's.id', 'd.scope_id')
            ->join('companies as c', 'c.id', 's.company_id')
            ->join('controls as k', 'k.id', 'd.control_id')
            ->join('control_editions as e', 'e.id', 'd.edition_id')
            ->leftJoin('positions as p', 'p.id', 'd.owner_position_id')
            ->select('s.company_id', 's.service', 's.period_from', 's.period_until', 's.processes', 's.stakeholders',
                's.needs', 's.cis_group', 's.cis_edition', 'd.id', 'd.scope_id', 'd.control_id', 'd.edition_id',
                'd.applicable', 'd.justification', 'd.created_at', 'd.review_on', 'd.owner_position_id', DB::raw(self::OWNER),
                'c.name as company', 'c.country', 'k.name', 'k.code', 'e.framework', 'e.edition', 'e.guidance')
            ->orderBy('d.id');
    }

    public static function valid(string $date): Builder
    {
        return DB::table('document_versions as v')
            ->join('documents as doc', 'doc.id', 'v.document_id')
            ->join('evidence_requests as r', 'r.id', 'doc.request_id')
            ->where('v.status', 'approved')->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at')
            ->where('r.period_from', '<=', $date)
            ->where('v.valid_from', '<=', $date)->where('v.valid_until', '>=', $date)
            ->whereDate('v.reviewed_at', '<=', $date)
            ->where(fn ($q) => $q->whereNull('v.obsolete_at')->orWhereDate('v.obsolete_at', '>', $date));
    }

    public static function requireSupport(User $user, int $decision, int $version): void
    {
        $request = self::valid(today()->toDateString())->join('control_support as cs', 'cs.version_id', 'v.id')
            ->where('cs.decision_id', $decision)->where('v.id', $version)->first(['r.*']);
        if (! $request || ! EvidencePolicy::file($user, $request)) {
            throw ValidationException::withMessages(['version_id' => 'Selecciona una evidencia autorizada, vigente y aprobada para este alcance.']);
        }
    }

    /** @return array<int,string> */
    public static function available(int $companyId, string $date): array
    {
        return self::valid($date)->where('v.company_id', $companyId)->pluck('v.title', 'v.id')->all();
    }

    /** @return list<int> */
    public static function versions(int $controlId, int $companyId, string $date): array
    {
        $cells = self::cells($date, $controlId, $companyId)->where('applicable', true);
        if ($cells->isEmpty() || $cells->contains('verified', false)) {
            return [];
        }

        return $cells->pluck('versions')->flatten()->unique()->values()->all();
    }

    /** La fecha de consulta limita el período requerido. Un día sin respaldo interrumpe la cobertura. */
    private static function supports(object $cell, Collection $files, string $date): bool
    {
        $next = $cell->period_from;
        foreach ($files->sortBy('period_from') as $file) {
            if ($file->period_from > $next) {
                break;
            }
            if ($file->period_until >= min($cell->period_until, $date)) {
                return true;
            }
            $next = max($next, CarbonImmutable::parse($file->period_until)->addDay()->toDateString());
        }

        return false;
    }

    public static function onDate(string $date): Builder
    {
        return self::decisions()->whereDate('d.created_at', '<=', $date)
            ->where('s.period_from', '<=', $date)->where('s.period_until', '>=', $date);
    }

    public static function visibleTo(User $user, int $control, int $company): bool
    {
        return $user->allows('view', 'control', $control, $company) || $user->allows('update', 'control', $control, $company);
    }

    private static function support(Collection $ids, string $date): Builder
    {
        return self::valid($date)->join('control_support as cs', 'cs.version_id', 'v.id')
            ->whereIn('cs.decision_id', $ids)->whereDate('cs.created_at', '<=', $date);
    }

    /** Calcula el estado de las decisiones seleccionadas sin cargar historiales ni referencias a archivos. */
    public static function states(Builder $decisions, string $date): Collection
    {
        $latest = DB::table('control_assessments')->whereColumn('decision_id', 'd.id')
            ->whereDate('created_at', '<=', $date)->orderByDesc('id')->limit(1)
            ->select('implemented', 'current_level', 'projected_level', 'target_level');
        $cells = $decisions->leftJoinLateral($latest, 'a')
            ->select('d.id', 's.company_id', 'd.control_id', 'd.scope_id', 'k.code', 'k.name', 'e.framework', 'e.edition',
                's.period_from', 's.period_until', 'd.applicable', 'a.implemented', 'a.current_level', 'a.projected_level', 'a.target_level')
            ->get();
        $support = self::support($cells->where('implemented', true)->pluck('id'), $date)
            ->get(['cs.decision_id', 'r.period_from', 'r.period_until'])->groupBy('decision_id');

        return $cells->each(function ($cell) use ($support, $date) {
            $cell->implemented ??= false;
            $cell->verified = $cell->implemented && self::supports($cell, $support->get($cell->id, collect()), $date);
        });
    }

    private static function cells(string $date, ?int $controlId = null, ?int $companyId = null): Collection
    {
        $decisions = self::onDate($date)
            ->leftJoin('iso_references as iso', 'iso.edition_id', 'e.id')
            ->addSelect(DB::raw('iso.edition_id IS NOT NULL AS iso'))
            ->when($controlId, fn ($q) => $q->where('d.control_id', $controlId))
            ->when($companyId, fn ($q) => $q->where('s.company_id', $companyId))->get();
        $ids = $decisions->pluck('id');
        $support = self::support($ids, $date)
            ->get(['cs.decision_id', 'v.id', 'v.title', 'v.number', 'r.period_from', 'r.period_until', 'r.id as request_id',
                'r.company_id', 'r.owner_position_id', 'r.owner_id'])->groupBy('decision_id');
        $assessments = DB::table('control_assessments as a')->leftJoin('positions as p', 'p.id', 'a.owner_position_id')
            ->whereIn('a.decision_id', $ids)->whereDate('a.created_at', '<=', $date)
            ->orderByDesc('a.id')->get(['a.id', 'a.decision_id', 'a.version_id', 'a.document_version_id',
                'a.implemented', 'a.current_level', 'a.target_level', 'a.measure', 'a.justification',
                'a.projected_level', 'a.projected_reason', 'a.target_reason',
                'a.created_at', 'a.owner_position_id', DB::raw(self::OWNER)])->groupBy('decision_id');

        return $decisions->map(function (object $cell) use ($support, $assessments, $date) {
            $documents = $support->get($cell->id, collect());
            $history = $assessments->get($cell->id, collect());
            $last = $history->first();
            $owner = $last?->owner_position_id !== null ? $last : $cell;
            $implemented = $last->implemented ?? false;

            return [
                ...(array) $cell,
                'implemented' => $implemented,
                'verified' => $implemented && self::supports($cell, $documents, $date),
                'versions' => $documents->pluck('id')->all(),
                'documents' => $documents->all(),
                'measure' => $last?->measure, 'owner' => $owner->owner, 'owner_position_id' => $owner->owner_position_id,
                'review_on' => $cell->review_on ?? $cell->period_until,
                'current_level' => $last?->current_level, 'target_level' => $last?->target_level,
                'history' => $history->map(fn ($row) => [...(array) $row, 'edition' => $cell->edition])->all(),
            ];
        });
    }

    public static function matrix(User $user, ?int $companyId = null, ?string $date = null, array $filters = []): array
    {
        $date ??= today()->toDateString();
        $cells = self::cells($date, isset($filters['control_id']) ? (int) $filters['control_id'] : null);

        return self::project($user, $cells->groupBy('control_id'), $companyId, $filters, $date);
    }

    /** La verificación interna se usa para calcular el estado del riesgo. Solo la matriz filtrada se puede proyectar al usuario. */
    public static function dashboard(User $user, string $date): array
    {
        $groups = self::cells($date)->groupBy('control_id');

        return [self::project($user, $groups, null, [], $date), self::verificationByCompany($groups)];
    }

    /** Para uso interno de la evaluación del riesgo, sin publicar los controles vinculados. */
    public static function verificationByCompany(Collection $groups): array
    {
        $verified = [];
        foreach ($groups as $control => $cells) {
            foreach ($cells->where('applicable', true)->groupBy('company_id') as $company => $applicable) {
                $verified[$company][$control] = $applicable->every('verified', true);
            }
        }

        return $verified;
    }

    private static function project(User $user, Collection $groups, ?int $companyId, array $filters, string $date): array
    {
        $rows = [];
        foreach ($groups as $id => $group) {
            // Una filial que tenga varios servicios cuenta una vez, al completarlos todos.
            $companies = $group->where('applicable', true)->groupBy('company_id');
            $implemented = $companies->filter(fn ($cells) => $cells->every('implemented', true))->count();
            $visible = $group->filter(fn ($cell) => ($companyId === null || $cell['company_id'] === $companyId)
                && (! isset($filters['scope_id']) || $cell['scope_id'] === (int) $filters['scope_id'])
                && (! isset($filters['country']) || $cell['country'] === $filters['country'])
                && self::visibleTo($user, $id, $cell['company_id']));
            if ($visible->isEmpty()) {
                continue;
            }
            $rows[] = [
                'id' => $id, 'code' => $group->first()['code'], 'name' => $group->first()['name'],
                'implemented_count' => $implemented, 'company_count' => $companies->count(),
                'coverage' => $companies->isEmpty() ? null : round(100 * $implemented / $companies->count(), 2),
                'verified' => $companies->isNotEmpty() && $companies->every(fn ($cells) => $cells->every('verified', true)),
                'cells' => $visible->values()->map(function ($cell) use ($user, $id) {
                    $cell['editable'] = $user->allows('update', 'control', $id, $cell['company_id']);
                    $cell['requestable'] = $user->allows('create', 'evidence', null, $cell['company_id']);
                    $cell['documents'] = collect($cell['documents'])->filter(fn ($file) => EvidencePolicy::file($user, (object) [
                        'id' => $file->request_id, 'company_id' => $file->company_id, 'owner_id' => $file->owner_id,
                        'owner_position_id' => $file->owner_position_id,
                    ]))->map(fn ($file) => ['id' => $file->id, 'title' => $file->title, 'number' => $file->number,
                        'period_from' => $file->period_from, 'period_until' => $file->period_until])->values()->all();
                    $cell['versions'] = array_column($cell['documents'], 'id');

                    return $cell;
                })->all(),
            ];
        }

        // Las referencias históricas se conservan en PostgreSQL. En la respuesta solo se
        // entregan identificadores de archivo que el usuario todavía pueda consultar.
        $cells = collect($rows)->pluck('cells')->flatten(1);
        $links = $cells->pluck('history')->flatten(1);
        // Las evaluaciones se registran hoy incluso al consultar un corte anterior.
        $today = today()->toDateString();
        $validToday = $date === $today ? null : self::valid($today)
            ->whereIn('v.id', $cells->pluck('versions')->flatten()->unique())->pluck('v.id')->flip();
        $visibleVersions = DocumentPolicy::permitted($user, $links->pluck('version_id')->merge($links->pluck('document_version_id')));
        foreach ($rows as $index => $row) {
            foreach ($row['cells'] as $i => $cell) {
                foreach ($cell['documents'] as $j => $file) {
                    $rows[$index]['cells'][$i]['documents'][$j]['available_today'] = $validToday === null || $validToday->has($file['id']);
                }
                foreach ($cell['history'] as $j => $assessment) {
                    $rows[$index]['cells'][$i]['history'][$j]['document_previewable'] =
                        $visibleVersions[$assessment['document_version_id']]['previewable'] ?? false;
                    foreach (['version_id', 'document_version_id'] as $key) {
                        if (! isset($visibleVersions[$assessment[$key]])) {
                            $rows[$index]['cells'][$i]['history'][$j][$key] = null;
                        }
                    }
                }
            }
        }

        return $rows;
    }

    public static function metrics(array $matrix): array
    {
        $cells = collect($matrix)->flatMap(fn ($row) => $row['cells']);
        $applicable = $cells->where('applicable', true);
        $rated = $applicable->whereNotNull('current_level');
        $radar = $rated->map(fn ($cell) => [
            'decision_id' => $cell['id'],
            'label' => $cell['code'].' · '.$cell['company'].' · '.$cell['service'],
            'current' => $cell['current_level'], 'target' => $cell['target_level'],
            'gap' => $cell['target_level'] - $cell['current_level'],
            'reason' => $cell['history'][0]['justification'],
            'version_id' => $cell['history'][0]['version_id'],
        ])->values();
        $cis = $cells->where('framework', 'cis')->groupBy('scope_id')->map(function ($group) {
            $selected = $group->where('applicable', true);
            $scope = $group->first();

            return [
                'label' => $scope['company'].' · '.$scope['service'].' · '.$scope['cis_edition'].' IG'.$scope['cis_group'],
                'selected' => $selected->pluck('code'), 'excluded' => $group->where('applicable', false)->pluck('code'),
                'progress' => $selected->isEmpty() ? null : round(100 * $selected->where('implemented', true)->count() / $selected->count(), 2),
            ];
        })->values();

        return [
            'maturity' => ['radar' => $radar, 'average' => $rated->isEmpty() ? null : round($rated->avg('current_level'), 2),
                'unrated' => $applicable->count() - $rated->count(),
                'unrated_controls' => $applicable->whereNull('current_level')
                    ->map(fn ($cell) => $cell['code'].' · '.$cell['company'].' · '.$cell['service'])->values()],
            'cis' => $cis,
        ];
    }
}
