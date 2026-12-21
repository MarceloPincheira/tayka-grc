<?php

namespace App\Risk\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type Coordinates array{score: int|float, scale: int, likelihood: int, impact: int, date: string, maximum: int}
 * @phpstan-type AssessmentPoint array{
 *     id: int, date: string, score: int|float, scale: int, likelihood: int, impact: int, maximum: int,
 *     support: array<int, list<int>>, baseline_id: int|null
 * }
 */
final class RiskAssessmentQuery
{
    /** Ambas fases usan el mismo corte y desempate que la ficha. Excluye las simulaciones privadas. */
    public static function at(Builder $risks, string $until, ?string $from = null): Builder
    {
        $latest = fn (string $kind) => DB::table('risk_assessments')
            ->whereColumn('risk_id', 'risks.id')->where('kind', $kind)
            ->where('assessed_on', '<=', $until)->when($from, fn ($q) => $q->where('assessed_on', '>=', $from))
            ->orderByDesc('assessed_on')->orderByDesc('id')->limit(1)
            ->select('id', 'score', 'scale', 'likelihood', 'impact', 'assessed_on as date', 'support', 'baseline_id');

        return $risks->leftJoinLateral($latest('inherente'), 'initial_point')
            ->leftJoinLateral($latest('residual'), 'final_point')
            ->select('risks.id', 'risks.company_id', 'risks.name', 'risks.method')
            ->selectRaw('to_jsonb(initial_point) as initial, to_jsonb(final_point) as remaining');
    }

    /**
     * El respaldo y la referencia se usan internamente y nunca se publican en la matriz.
     *
     * @return AssessmentPoint|null
     */
    public static function point(?string $json, string $method): ?array
    {
        if ($json === null) {
            return null;
        }
        $assessment = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $assessment['maximum'] = match ($method) {
            'asset' => 80,
            'process' => 25,
            default => $assessment['scale'] ** 2,
        };

        return $assessment;
    }

    /**
     * @param  AssessmentPoint|null  $point
     * @return ($point is null ? null : Coordinates)
     */
    public static function coordinates(?array $point): ?array
    {
        if (! $point) {
            return null;
        }

        return array_intersect_key($point, array_flip(['score', 'scale', 'likelihood', 'impact', 'date', 'maximum']));
    }
}
