<?php

namespace App\Compliance\Queries;

use App\Compliance\Data\ControlFiltersData;
use App\Compliance\Models\Benchmark;
use App\Compliance\Models\ControlEquivalent;
use App\Compliance\Models\GroupDeclaration;
use App\Compliance\Policies\BenchmarkPolicy;
use App\Identity\Models\CorporateGroup;
use App\Identity\Models\Position;
use App\Models\User;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;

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
        $frameworkAccess = [];
        foreach (['view', 'catalog', 'import', 'map', 'scope', 'declaration', 'request', 'certify'] as $operation) {
            $frameworkAccess[$operation] = $actor->allows('manage', 'control', null, null, 'frameworks.'.$operation);
        }
        $benchmarkCompanies = Scope::companies($actor, 'control', 'manage', 'benchmarks.view')->pluck('id')->all();
        $scopes = ControlAccessQuery::scopes($actor, $cells, $frameworkAccess['view']);
        $companies = ControlAccessQuery::companies($actor, $scopes, $frameworkAccess['view'], $benchmarkCompanies);
        $editableCompanies = $manage
            ? $companies->pluck('id')
            : $cells->where('editable', true)->pluck('company_id')->unique();
        $legalEditable = Scope::companies($actor, 'control', 'manage', 'legal.update')->pluck('id');
        $legalCompanies = Scope::companies($actor, 'control', 'view', 'legal.view')->pluck('id');
        $legalEditable = $legalEditable->intersect($legalCompanies)->values();
        $defaults = $legalEditable;
        if (! CorporateGroup::sharedSgsi()) {
            $declaration = GroupDeclaration::query()->latest('version')->first();
            if ($declaration) {
                $defaults = $legalEditable->intersect($declaration->companies()->pluck('company_id'));
            } elseif (! CorporateGroup::current()['name'] && $legalEditable->count() !== 1) {
                $defaults = collect();
            }
        }
        $legalCells = ControlDocumentQuery::legalCells($actor, $filters, $today);
        $editableCompanies = $editableCompanies->merge($legalEditable)->unique();
        $editable = $manage || $editableCompanies->isNotEmpty();

        return [
            'corporateName' => CorporateGroup::current()['name'],
            'declarations' => GroupDeclarationQuery::history($actor),
            'decidedScopes' => $manage && $frameworkAccess['view'] ? GroupDeclarationQuery::decidedScopes($actor) : [],
            'filters' => $filters->toArray(),
            'today' => $today,
            'manage' => $manage,
            'frameworkAccess' => $frameworkAccess,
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
            'legalDefaults' => $defaults->values(),
            'legalCompanies' => $legalCompanies,
            'legalEditable' => $legalEditable, 'legalCells' => $legalCells,
            'obligations' => ControlDocumentQuery::obligations($actor, $legalCells->pluck('id')->all(), $legalCompanies->all(), $filters),
            'positions' => $editable ? Position::options() : [],
            'staffed' => $editable ? Position::staffed($editableCompanies->values()->all()) : [],
            'policies' => ($manage || $cells->contains('editable', true)) ? ControlDocumentQuery::policies($actor) : [],
            'editions' => $frameworkAccess['view'] ? ControlCatalogQuery::editions() : [],
            'links' => $frameworkAccess['view'] ? ControlEquivalent::all(['id', 'control_id', 'equivalent_id']) : [],
            'evidence' => ($manage || $legalEditable->isNotEmpty() || $cells->contains('reusable', true)) ? ControlDocumentQuery::evidence($actor, $today) : [],
            ...$this->benchmarkOptions($actor, $benchmarkCompanies),
        ];
    }

    /**
     * @param  list<int>  $companies
     * @return array<string, mixed>
     */
    private function benchmarkOptions(User $actor, array $companies): array
    {
        $view = $companies || $actor->allows('manage', 'control', null, null, 'benchmarks.view');
        $writable = Scope::companies($actor, 'control', 'manage', 'benchmarks.record')->pluck('id')->flip();
        $record = $writable->isNotEmpty() || $actor->allows('manage', 'control', null, null, 'benchmarks.record');
        $access = ['view' => $view, 'record' => $record, 'import' => $record && BenchmarkPolicy::import($actor)];
        if (! $companies) {
            return ['benchmarkAccess' => $access, 'assets' => [], 'benchmarks' => []];
        }

        $assets = InventoryQuery::visible($actor, 'assets')->whereIn('company_id', $companies)->get(['id', 'company_id', 'name']);
        foreach ($assets as $asset) {
            $asset->recordable = $writable->has($asset->company_id);
        }
        $benchmarks = Benchmark::query()
            ->whereIn('asset_id', $assets->pluck('id'))
            ->latest('id')
            ->get(['id', 'asset_id', 'technology', 'profile', 'version', 'tested_on', 'source', 'result']);

        return ['benchmarkAccess' => $access, 'assets' => $assets, 'benchmarks' => $benchmarks];
    }
}
