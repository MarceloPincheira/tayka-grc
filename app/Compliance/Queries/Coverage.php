<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\ControlAssessment;
use App\Compliance\Policies\EvidencePolicy;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type Filters array{control_id?: int|numeric-string|null, scope_id?: int|numeric-string|null, country?: string|null, ...}
 * @phpstan-type Assessment array{
 *     created_at: string, implemented: bool, current_level: ?int, projected_level: ?int,
 *     justification: string, version_id: ?int, document_version_id: ?int, ...
 * }
 * @phpstan-type Cell array{
 *     id: int, control_id: int, code: string, name: string, company_id: int, company: string, country: string,
 *     scope_id: int, service: string, period_until: string, applicable: bool, implemented: bool, verified: bool,
 *     current_level: ?int, target_level: ?int, framework: string, cis_edition: ?string, cis_group: ?int,
 *     versions: list<int>, history: list<Assessment>, ...
 * }
 * @phpstan-type SourceCell Cell&array{documents: list<\stdClass>, ...}
 * @phpstan-type VisibleCell Cell&array{
 *     documents: list<array{
 *         id: int, title: string, number: int, period_from: string, period_until: string, available_today: bool
 *     }>,
 *     editable: bool, requestable: bool, ...
 * }
 * @phpstan-type ControlRow array{
 *     id: int, code: string, name: string, implemented_count: int, company_count: int,
 *     coverage: ?float, verified: bool, cells: list<VisibleCell>
 * }
 * @phpstan-type Verification array<int, array<int, bool>>
 */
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
            ->select([
                's.company_id', 's.service', 's.period_from', 's.period_until', 's.processes', 's.stakeholders',
                's.needs', 's.cis_group', 's.cis_edition', 'd.id', 'd.scope_id', 'd.control_id', 'd.edition_id',
                'd.applicable', 'd.justification', 'd.created_at', 'd.review_on', 'd.owner_position_id',
                DB::raw(self::OWNER),
                'c.name as company', 'c.country', 'k.name', 'k.code', 'e.framework', 'e.edition', 'e.guidance',
            ])
            ->orderBy('d.id');
    }

    public static function valid(string $date): Builder
    {
        return DB::table('document_versions as v')
            ->join('documents as doc', 'doc.id', 'v.document_id')
            ->join('evidence_requests as r', 'r.id', 'doc.request_id')
            ->where('v.status', 'approved')
            ->whereNotNull('v.confirmed_at')
            ->whereNull('v.damaged_at')
            ->where('r.period_from', '<=', $date)
            ->where('v.valid_from', '<=', $date)
            ->where('v.valid_until', '>=', $date)
            ->whereDate('v.reviewed_at', '<=', $date)
            ->where(fn ($q) => $q->whereNull('v.obsolete_at')->orWhereDate('v.obsolete_at', '>', $date));
    }

    public static function requireSupport(User $user, int $decision, int $version): void
    {
        $request = self::valid(today()->toDateString())
            ->join('control_support as cs', 'cs.version_id', 'v.id')
            ->where('cs.decision_id', $decision)
            ->where('v.id', $version)
            ->first(['r.*']);
        if (! $request || ! EvidencePolicy::file($user, $request)) {
            throw ValidationException::withMessages([
                'version_id' => 'Selecciona una evidencia autorizada, vigente y aprobada para este alcance.',
            ]);
        }
    }

    /** @return array<int,string> */
    public static function available(int $companyId, string $date): array
    {
        return self::valid($date)
            ->where('v.company_id', $companyId)
            ->pluck('v.title', 'v.id')
            ->all();
    }

    /** @return list<int> */
    public static function versions(int $controlId, int $companyId, string $date): array
    {
        $cells = self::cells($date, $controlId, $companyId)
            ->where('applicable', true);
        if ($cells->isEmpty() || $cells->contains('verified', false)) {
            return [];
        }

        return $cells->pluck('versions')->flatten()->unique()->values()->all();
    }

    /**
     * La fecha de consulta limita el período requerido. Un día sin respaldo interrumpe la cobertura.
     *
     * @param  Collection<int, \stdClass>  $files
     */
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
        return self::decisions()
            ->whereDate('d.created_at', '<=', $date)
            ->where('s.period_from', '<=', $date)
            ->where('s.period_until', '>=', $date);
    }

    public static function visibleTo(User $user, int $control, int $company): bool
    {
        return $user->allows('view', 'control', $control, $company)
            || $user->allows('update', 'control', $control, $company);
    }

    /** Versión por lote de visibleTo para decisiones y sus enlaces de navegación. */
    public static function visibleDecisions(User $actor): Builder
    {
        $decisions = self::decisions();
        if ($actor->allows('view', 'control') || $actor->allows('update', 'control')) {
            return $decisions;
        }

        return $decisions->where(fn (Builder $query) => $query
            ->whereExists(AccessPolicy::scopedGrants($actor, 'view', 'control', 'd.control_id', 's.company_id'))
            ->orWhereExists(AccessPolicy::scopedGrants($actor, 'update', 'control', 'd.control_id', 's.company_id')));
    }

    /** @param Collection<int, int> $ids */
    private static function support(Collection $ids, string $date): Builder
    {
        return self::valid($date)
            ->join('control_support as cs', 'cs.version_id', 'v.id')
            ->whereIn('cs.decision_id', $ids)
            ->whereDate('cs.created_at', '<=', $date);
    }

    /**
     * Calcula el estado de las decisiones seleccionadas sin cargar historiales ni referencias a archivos.
     *
     * @return Collection<int, \stdClass>
     */
    public static function states(Builder $decisions, string $date): Collection
    {
        $latest = ControlAssessment::query()
            ->toBase()
            ->whereColumn('decision_id', 'd.id')
            ->whereDate('created_at', '<=', $date)
            ->orderByDesc('id')
            ->limit(1)
            ->select('implemented', 'current_level', 'projected_level', 'target_level');
        $cells = $decisions->leftJoinLateral($latest, 'a')
            ->select([
                'd.id', 'd.control_id', 'd.scope_id', 'd.applicable',
                's.company_id', 's.period_from', 's.period_until',
                'k.code', 'k.name', 'e.framework', 'e.edition',
                'a.implemented', 'a.current_level', 'a.projected_level', 'a.target_level',
            ])
            ->get();
        $implemented = $cells->where('implemented', true)->pluck('id');
        $support = self::support($implemented, $date)
            ->get(['cs.decision_id', 'r.period_from', 'r.period_until'])
            ->groupBy('decision_id');

        return $cells->each(function ($cell) use ($support, $date) {
            $cell->implemented ??= false;
            $cell->verified = $cell->implemented && self::supports($cell, $support->get($cell->id, collect()), $date);
        });
    }

    /**
     * @param  Collection<int, int>  $ids
     * @return Collection<int, Collection<int, \stdClass>>
     */
    private static function assessmentHistory(Collection $ids, string $date): Collection
    {
        return DB::table('control_assessments as a')
            ->leftJoin('positions as p', 'p.id', 'a.owner_position_id')
            ->whereIn('a.decision_id', $ids)
            ->whereDate('a.created_at', '<=', $date)
            ->orderByDesc('a.id')
            ->get([
                'a.id', 'a.decision_id', 'a.version_id', 'a.document_version_id',
                'a.implemented', 'a.current_level', 'a.target_level', 'a.measure', 'a.justification',
                'a.projected_level', 'a.projected_reason', 'a.target_reason',
                'a.created_at', 'a.owner_position_id', DB::raw(self::OWNER),
            ])
            ->groupBy('decision_id');
    }

    /** @return Collection<int, SourceCell> */
    private static function cells(string $date, ?int $controlId = null, ?int $companyId = null): Collection
    {
        $decisions = self::onDate($date)
            ->leftJoin('iso_references as iso', 'iso.edition_id', 'e.id')
            ->addSelect(DB::raw('iso.edition_id IS NOT NULL AS iso'))
            ->when($controlId, fn ($q) => $q->where('d.control_id', $controlId))
            ->when($companyId, fn ($q) => $q->where('s.company_id', $companyId))
            ->get();
        $ids = $decisions->pluck('id');
        $support = self::support($ids, $date)
            ->get([
                'cs.decision_id', 'v.id', 'v.title', 'v.number', 'r.period_from', 'r.period_until',
                'r.id as request_id', 'r.company_id', 'r.owner_position_id', 'r.owner_id',
            ])
            ->groupBy('decision_id');
        $assessments = self::assessmentHistory($ids, $date);

        // El select de decisions() y los dos históricos forman el contrato interno previo al filtro de permisos.
        /** @var Collection<int, SourceCell> $cells */
        $cells = $decisions->map(function (object $cell) use ($support, $assessments, $date) {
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
                'measure' => $last?->measure,
                'owner' => $owner->owner,
                'owner_position_id' => $owner->owner_position_id,
                'review_on' => $cell->review_on ?? $cell->period_until,
                'current_level' => $last?->current_level,
                'target_level' => $last?->target_level,
                'history' => $history->map(fn ($row) => [...(array) $row, 'edition' => $cell->edition])->all(),
            ];
        });

        return $cells;
    }

    /**
     * @param  Filters  $filters
     * @return list<ControlRow>
     */
    public static function matrix(User $user, ?int $companyId = null, ?string $date = null, array $filters = []): array
    {
        $date ??= today()->toDateString();
        $cells = self::cells($date, isset($filters['control_id']) ? (int) $filters['control_id'] : null);

        return CoverageProjection::forUser($user, $cells->groupBy('control_id'), $companyId, $filters, $date);
    }

    /**
     * La verificación interna se usa para calcular el estado del riesgo. Solo la matriz filtrada se puede proyectar al usuario.
     *
     * @return array{list<ControlRow>, Verification}
     */
    public static function dashboard(User $user, string $date): array
    {
        $groups = self::cells($date)->groupBy('control_id');

        return [CoverageProjection::forUser($user, $groups, null, [], $date), self::verificationByCompany($groups)];
    }

    /**
     * Para uso interno de la evaluación del riesgo, sin publicar los controles vinculados.
     *
     * @template T of SourceCell|\stdClass
     *
     * @param  Collection<int, Collection<int, T>>  $groups
     * @return Verification
     */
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

    /**
     * @param  list<ControlRow>  $matrix
     * @return Collection<int, VisibleCell>
     */
    public static function visibleCells(array $matrix): Collection
    {
        return collect($matrix)->flatMap(fn ($row) => $row['cells']);
    }

    /**
     * @param  list<ControlRow>  $matrix
     * @return array{
     *     maturity: array{
     *         radar: Collection<int, covariant array<string, int|string|null>>, average: ?float,
     *         unrated: int, unrated_controls: Collection<int, covariant string>
     *     },
     *     cis: Collection<int, array{label: string, selected: Collection<int, string>, excluded: Collection<int, string>, progress: ?float}>
     * }
     */
    public static function metrics(array $matrix): array
    {
        $cells = self::visibleCells($matrix);
        $applicable = $cells->where('applicable', true);
        $rated = $applicable->whereNotNull('current_level');
        $radar = $rated->map(fn ($cell) => [
            'decision_id' => $cell['id'],
            'label' => $cell['code'].' · '.$cell['company'].' · '.$cell['service'],
            'current' => $cell['current_level'],
            'target' => $cell['target_level'],
            'gap' => $cell['target_level'] - $cell['current_level'],
            'reason' => $cell['history'][0]['justification'],
            'version_id' => $cell['history'][0]['version_id'],
        ])->values();
        $cis = $cells->where('framework', 'cis')->groupBy('scope_id')->map(function ($group) {
            $selected = $group->where('applicable', true);
            $scope = $group->first();
            $implemented = $selected->where('implemented', true)->count();
            $edition = $scope['cis_edition'].' IG'.$scope['cis_group'];

            return [
                'label' => $scope['company'].' · '.$scope['service'].' · '.$edition,
                'selected' => $selected->map(fn ($cell) => $cell['code'])->values(),
                'excluded' => $group->where('applicable', false)->map(fn ($cell) => $cell['code'])->values(),
                'progress' => $selected->isEmpty() ? null : round(100 * $implemented / $selected->count(), 2),
            ];
        })->values();

        return [
            'maturity' => [
                'radar' => $radar,
                'average' => $rated->isEmpty() ? null : round($rated->avg('current_level'), 2),
                'unrated' => $applicable->count() - $rated->count(),
                'unrated_controls' => $applicable->whereNull('current_level')
                    ->map(fn ($cell) => $cell['code'].' · '.$cell['company'].' · '.$cell['service'])
                    ->values(),
            ],
            'cis' => $cis,
        ];
    }
}
