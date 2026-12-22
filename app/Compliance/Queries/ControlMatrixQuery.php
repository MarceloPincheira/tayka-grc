<?php

namespace App\Compliance\Queries;

use App\Compliance\Data\ControlFiltersData;
use App\Models\User;
use App\Risk\Queries\ResolvedTopicQuery;
use Illuminate\Support\Collection;
use stdClass;

/**
 * @phpstan-import-type ControlRow from Coverage
 * @phpstan-import-type VisibleCell from Coverage
 */
final class ControlMatrixQuery
{
    /** @return list<ControlRow> */
    public static function forPage(User $actor, ControlFiltersData $filters, string $today): array
    {
        $matrix = Coverage::matrix($actor, $filters->company(), $filters->cutoff($today), $filters->toArray());
        $companies = [];
        foreach ($matrix as $row) {
            $companies[$row['id']] = array_column($row['cells'], 'company_id');
        }

        $agreements = ResolvedTopicQuery::forControls($actor, $companies);
        $requests = EvidenceRequestQuery::openByDecision($actor, Coverage::visibleCells($matrix)->pluck('id')->all());

        foreach ($matrix as $index => $row) {
            $topics = $agreements[$row['id']] ?? [];
            $matrix[$index]['cells'] = self::forCurrentPeriod($row['cells'], $today, $topics, $requests);
        }

        return $matrix;
    }

    /**
     * @param  list<VisibleCell>  $cells
     * @param  array<int, Collection<int, stdClass>>  $topics
     * @param  array<int, list<array{id: int, title: string, status: string, due_on: string}>>  $requests
     * @return list<VisibleCell>
     */
    private static function forCurrentPeriod(array $cells, string $today, array $topics, array $requests): array
    {
        return array_map(static function (array $cell) use ($today, $topics, $requests) {
            $cell['editable'] = $cell['editable'] && $cell['period_until'] >= $today;
            $cell['topics'] = $topics[$cell['company_id']] ?? [];
            $cell['open_requests'] = $requests[$cell['id']] ?? [];

            return $cell;
        }, $cells);
    }
}
