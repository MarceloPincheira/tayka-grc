<?php

namespace App\Compliance\Queries;

use App\Compliance\Data\ControlFiltersData;
use App\Models\User;
use App\Risk\Queries\ResolvedTopicQuery;
use App\Risk\Queries\RiskQuery;

/**
 * @phpstan-import-type ControlRow from Coverage
 */
final class ControlMatrixQuery
{
    /** @return list<ControlRow> */
    public static function forPage(User $actor, ControlFiltersData $filters, string $today): array
    {
        $cutoff = $filters->cutoff($today);
        $matrix = Coverage::matrix($actor, $filters->company(), $cutoff, $filters->toArray());
        $companies = [];
        foreach ($matrix as $row) {
            $companies[$row['id']] = array_column($row['cells'], 'company_id');
        }

        $agreements = ResolvedTopicQuery::forControls($actor, $companies);
        $ids = Coverage::visibleCells($matrix)->pluck('id')->all();
        $requests = EvidenceRequestQuery::openByDecision($actor, $ids);
        $summary = EvidenceRequestQuery::summaryByDecision($actor, $ids, $cutoff);
        $risks = RiskQuery::byDecision($actor, $ids);

        foreach ($matrix as $index => $row) {
            foreach ($row['cells'] as $offset => $cell) {
                $id = $cell['id'];
                $cell['editable'] = $cell['editable'] && $cell['period_until'] >= $today;
                $cell['topics'] = $agreements[$row['id']][$cell['company_id']] ?? [];
                $cell['open_requests'] = $requests[$id] ?? [];
                $cell['evidence_summary'] = $summary[$id] ?? ['approved' => 0, 'required' => 0];
                $cell['risks'] = $risks[$id] ?? [];
                $matrix[$index]['cells'][$offset] = $cell;
            }
        }

        return $matrix;
    }
}
