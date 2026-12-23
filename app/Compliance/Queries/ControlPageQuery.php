<?php

namespace App\Compliance\Queries;

use App\Compliance\Data\ControlFiltersData;
use App\Compliance\Models\Benchmark;
use App\Compliance\Models\ControlEquivalent;
use App\Identity\Models\CorporateGroup;
use App\Identity\Models\Position;
use App\Models\User;
use App\Workspace\Queries\InventoryQuery;

final class ControlPageQuery
{
    public function __construct(private EvidencePageQuery $evidence) {}

    /** @return array<string, mixed> */
    public function read(User $actor, ControlFiltersData $filters): array
    {
        $today = today()->toDateString();
        $manage = $actor->allows('manage', 'control');
        $matrix = ControlMatrixQuery::forPage($actor, $filters, $today);
        $cells = Coverage::visibleCells($matrix);
        $scopes = ControlAccessQuery::scopes($actor, $cells, $manage);
        $companies = ControlAccessQuery::companies($actor, $scopes, $manage);
        $editableCompanies = $manage
            ? $companies->pluck('id')
            : $cells->where('editable', true)->pluck('company_id')->unique();
        $editable = $manage || $editableCompanies->isNotEmpty();

        return [
            'corporateName' => CorporateGroup::current()['name'],
            'declarations' => GroupDeclarationQuery::history($actor),
            'filters' => $filters->toArray(),
            'today' => $today,
            'manage' => $manage,
            'partial' => ! $actor->allows('view', 'control'),
            'can_committee' => $actor->hasAnyRole(['oficial', 'comite']),
            'can_risk' => $actor->allows('view', 'risks'),
            'companies' => $companies,
            'scopes' => $scopes,
            'matrix' => $matrix,
            'evidenceWork' => $this->evidence->work($actor, $cells->pluck('id')->all()),
            ...Coverage::metrics($matrix),
            'measures' => ControlMeasureQuery::forControls($actor, $cells, $filters->cutoff($today)),
            'measureOptions' => ControlMeasureQuery::options($actor, $filters->cutoff($today)),
            'obligations' => ControlDocumentQuery::obligations($actor, $cells->pluck('id')->all()),
            'positions' => $editable ? Position::options() : [],
            'staffed' => $editable ? Position::staffed($editableCompanies->values()->all()) : [],
            'policies' => $editable ? ControlDocumentQuery::policies($actor) : [],
            'editions' => $manage ? ControlCatalogQuery::editions() : [],
            'links' => $manage ? ControlEquivalent::all(['id', 'control_id', 'equivalent_id']) : [],
            'evidence' => $manage ? ControlDocumentQuery::evidence($actor, $today) : [],
            ...$this->benchmarkOptions($actor, $manage),
        ];
    }

    /** @return array{assets: iterable<int, object>, benchmarks: iterable<int, object>} */
    private function benchmarkOptions(User $actor, bool $manage): array
    {
        if (! $manage) {
            return ['assets' => [], 'benchmarks' => []];
        }

        $assets = InventoryQuery::visible($actor, 'assets')->get(['id', 'company_id', 'name']);
        $benchmarks = Benchmark::query()
            ->whereIn('asset_id', $assets->pluck('id'))
            ->latest('id')
            ->get(['id', 'asset_id', 'technology', 'profile', 'version', 'tested_on', 'source', 'result']);

        return ['assets' => $assets, 'benchmarks' => $benchmarks];
    }
}
