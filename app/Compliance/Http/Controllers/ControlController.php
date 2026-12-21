<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ApplyControlScope;
use App\Compliance\Actions\AssessControl;
use App\Compliance\Actions\AssignPendingOwner;
use App\Compliance\Data\AssessmentData;
use App\Compliance\Data\ControlScopeData;
use App\Compliance\Data\DecisionData;
use App\Compliance\Data\OwnerPositionData;
use App\Compliance\Models\Control;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\ControlMeasureQuery;
use App\Compliance\Queries\Coverage;
use App\Compliance\Queries\GroupDeclarationQuery;
use App\Identity\Models\CorporateGroup;
use App\Identity\Models\Position;
use App\Risk\Queries\RiskQuery;
use App\Support\Services\Audit;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class ControlController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate(['company_id' => 'nullable|integer|min:1', 'date' => 'nullable|date_format:Y-m-d',
            'control_id' => 'nullable|integer|min:1', 'scope_id' => 'nullable|integer|min:1', 'country' => 'nullable|string|max:100']);
        $company = $request->integer('company_id') ?: null;
        $manage = $user->allows('manage', 'control');
        $matrix = Coverage::matrix($user, $company, $filters['date'] ?? null, $filters);
        $resolved = DB::table('committee_topics')->where('origin_type', 'control')->whereNotNull('resolved_at')
            ->whereIn('origin_id', array_column($matrix, 'id'))->pluck('origin_id')->flip();
        $topics = [];
        foreach ($matrix as $i => $row) {
            foreach ($row['cells'] as $j => $cell) {
                if ($cell['period_until'] < today()->toDateString()) {
                    $matrix[$i]['cells'][$j]['editable'] = false;
                }
                $matrix[$i]['cells'][$j]['topics'] = $resolved->has($row['id'])
                    ? ($topics[$row['id']][$cell['company_id']] ??= RiskQuery::controlTopics($user, $row['id'], $cell['company_id']))
                    : [];
            }
        }
        $cells = collect($matrix)->flatMap(fn ($row) => $row['cells']);
        $visibleScopes = DB::table('control_scopes')->orderByDesc('period_from')
            ->get(['id', 'company_id', 'service', 'period_from', 'period_until', 'processes', 'stakeholders', 'needs', 'cis_group', 'cis_edition', ...($manage ? ['declaration_id'] : [])])
            ->filter(fn ($s) => $manage || $cells->contains('scope_id', $s->id) || $user->allows('view', 'control', null, $s->company_id))->values();
        $companies = DB::table('companies')->orderBy('name')->get(['id', 'name', 'country'])
            ->filter(fn ($c) => $manage || $visibleScopes->contains('company_id', $c->id) || $user->allows('view', 'control', null, $c->id))->values();
        abort_unless($manage || $companies->count() || $user->allows('view', 'control'), 403);
        $editableCompanies = $manage ? $companies->pluck('id') : $cells->where('editable', true)->pluck('company_id')->unique()->values();
        $editable = $manage || $editableCompanies->isNotEmpty();
        $obligations = DB::table('legal_obligations as l')->leftJoin('positions as p', 'p.id', 'l.owner_position_id')
            ->whereIn('l.decision_id', $cells->pluck('id'))->orderByDesc('l.id')->get([
                'l.id', 'l.decision_id', 'l.regulation', 'l.article', 'l.duty', 'l.owner_position_id', 'l.version_id',
                'l.valid_from', 'l.valid_until', 'l.status', DB::raw("coalesce(p.name, 'Cargo pendiente') as owner"),
            ]);
        $permitted = DocumentPolicy::permitted($user, $obligations->pluck('version_id'));
        foreach ($obligations as $obligation) {
            if (! isset($permitted[$obligation->version_id])) {
                $obligation->version_id = null;
            }
        }
        $assets = $manage ? InventoryQuery::visible($user, 'assets')->get(['id', 'company_id', 'name']) : collect();
        $policies = $editable ? DocumentPolicy::current()->get()->filter(fn ($v) => DocumentPolicy::download($user, $v))
            ->map(fn ($v) => ['id' => $v->id, 'title' => $v->title, 'company_id' => $v->company_id, 'number' => $v->number])->values() : [];
        $evidence = $manage ? Coverage::valid(today()->toDateString())
            ->join('control_decisions as d', 'r.decision_id', 'd.id')->join('control_scopes as s', 's.id', 'd.scope_id')
            ->get(['v.title', 'v.id as version_id', 'v.number', 'v.valid_until', 'r.period_from', 'r.period_until', 'r.id',
                'r.company_id', 'r.owner_position_id', 'r.owner_id', 'd.control_id', 's.service'])
            ->filter(fn ($v) => EvidencePolicy::file($user, $v))
            ->map(fn ($v) => ['id' => $v->version_id, 'title' => $v->title, 'company_id' => $v->company_id, 'number' => $v->number,
                'control_id' => $v->control_id, 'service' => $v->service, 'valid_until' => $v->valid_until,
                'period_from' => $v->period_from, 'period_until' => $v->period_until])->values() : [];
        Audit::record('control.view', 'control', $company ?? 'group', $filters);

        return Inertia::render('Compliance/Controls', [
            'declarations' => GroupDeclarationQuery::history($user),
            'corporateName' => CorporateGroup::current()['name'],
            'filters' => $filters, 'manage' => $manage, 'matrix' => $matrix, ...Coverage::metrics($matrix),
            'companies' => $companies,
            'positions' => $editable ? Position::options() : [],
            'staffed' => $editable ? Position::staffed($editableCompanies->all()) : [],
            'editions' => $manage ? DB::table('control_editions as e')->join('controls as c', 'c.id', 'e.control_id')
                ->leftJoin('iso_references as iso', 'iso.edition_id', 'e.id')
                ->orderBy('e.id')->get(['e.id', 'e.control_id', 'e.framework', 'e.edition', 'e.guidance',
                    'c.name', 'c.code', 'iso.section', DB::raw('iso.edition_id IS NOT NULL AS iso')]) : [],
            'links' => $manage ? DB::table('control_equivalents')->get() : [],
            'scopes' => $visibleScopes, 'obligations' => $obligations, 'policies' => $policies, 'today' => today()->toDateString(),
            'can_committee' => $user->hasAnyRole(['oficial', 'comite']), 'can_risk' => $user->allows('view', 'risks'),
            'assets' => $assets,
            'benchmarks' => DB::table('benchmarks')->whereIn('asset_id', $assets->pluck('id'))->orderByDesc('id')
                ->get(['id', 'asset_id', 'technology', 'profile', 'version', 'tested_on', 'source', 'result']),
            'evidence' => $evidence,
            'measures' => ControlMeasureQuery::forControls($user, $cells, $filters['date'] ?? today()->toDateString()),
        ]);
    }

    public function catalog(Request $request): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $data = $request->validate([
            'code' => 'required|string|max:80', 'name' => 'required|string|max:255',
            'framework' => 'required|in:annex,requirement,cis', 'edition' => 'required|string|max:80',
            'guidance' => 'nullable|string|max:10000|prohibited_unless:framework,annex',
        ]);
        DB::transaction(function () use ($data) {
            $control = Control::query()->firstOrCreate(['code' => $data['code']], ['name' => $data['name']]);
            $editions = DB::table('control_editions')->where('control_id', $control->id);
            if ($control->name !== $data['name'] || (clone $editions)->where('framework', '<>', $data['framework'])->exists()) {
                throw ValidationException::withMessages(['code' => 'El código corporativo ya identifica otro control.']);
            }
            if ($editions->where('edition', $data['edition'])->exists()) {
                throw ValidationException::withMessages(['edition' => 'Esta edición ya existe.']);
            }
            $edition = DB::table('control_editions')->insertGetId(['control_id' => $control->id,
                'framework' => $data['framework'], 'edition' => $data['edition'], 'guidance' => $data['guidance'] ?? null]);
            Audit::record('control.edition', 'control', $control->id, ['edition_id' => $edition]);
        });

        return back();
    }

    public function scope(Request $request, ApplyControlScope $action): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $scopeId = $action->create($request->user(), ControlScopeData::validateAndCreate($request->all()));
        Inertia::flash('created_scope_id', $scopeId);

        return back();
    }

    public function decide(Request $request, ApplyControlScope $action): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $action->decide($request->user(), DecisionData::validateAndCreate($request->all()));

        return back();
    }

    public function assignOwner(Request $request, int $id, AssignPendingOwner $assign): RedirectResponse
    {
        $assign->decision($request->user(), $id, OwnerPositionData::validateAndCreate($request->all()));

        return back()->with('success', 'Cargo asignado a la decisión.');
    }

    public function equivalent(Request $request): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $data = $request->validate(['control_id' => 'required|integer|exists:controls,id', 'equivalent_id' => 'required|integer|different:control_id|exists:controls,id']);
        DB::transaction(function () use ($data) {
            $frameworks = DB::table('control_editions')->whereIn('control_id', array_values($data))->distinct()->pluck('framework');
            if (! $frameworks->contains('cis') || $frameworks->count() !== 2) {
                throw ValidationException::withMessages(['equivalent_id' => 'Selecciona controles de marcos distintos.']);
            }
            sort($data);
            DB::table('control_equivalents')->insertOrIgnore(['control_id' => $data[0], 'equivalent_id' => $data[1]]);
            Audit::record('control.equivalent', 'control', $data[0], ['equivalent_id' => $data[1]]);
        });

        return back();
    }

    public function reuse(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $version = $request->validate(['version_id' => 'required|integer'])['version_id'];
        DB::transaction(function () use ($id, $version, $request) {
            $target = Coverage::decisions()->where('d.id', $id)->where('applicable', true)->firstOrFail();
            if ($target->period_until < today()->toDateString()) {
                throw ValidationException::withMessages(['version_id' => 'El alcance ya terminó. Selecciona un período abierto.']);
            }
            $file = DocumentPolicy::versions()->where('v.id', $version)->first();
            if (! $file || ! DocumentPolicy::download($request->user(), $file)) {
                throw ValidationException::withMessages(['version_id' => 'Selecciona una versión disponible.']);
            }
            $source = Coverage::valid(today()->toDateString())->where('v.id', $version)
                ->join('control_decisions as d', 'r.decision_id', 'd.id')->join('control_scopes as s', 's.id', 'd.scope_id')
                ->where('v.company_id', $target->company_id)->where('s.service', $target->service)
                ->where('r.period_from', '<=', $target->period_from)->where('v.valid_until', '>=', $target->period_from)
                ->where('r.period_until', '>=', max($target->period_from, today()->toDateString()))->value('d.control_id');
            if (! $source || ($source !== $target->control_id && ! DB::table('control_equivalents')
                ->where('control_id', min($source, $target->control_id))->where('equivalent_id', max($source, $target->control_id))->exists())) {
                throw ValidationException::withMessages(['version_id' => 'Verifique la correspondencia, el servicio, la empresa y el período cubierto.']);
            }
            DB::table('control_support')->insertOrIgnore(['decision_id' => $id, 'version_id' => $version, 'created_at' => now()]);
            Audit::record('control.reuse', 'control_decision', $id, ['version_id' => $version]);
        });

        return back();
    }

    public function assess(Request $request, int $id, AssessControl $action): RedirectResponse
    {
        $action->execute($request->user(), $id, AssessmentData::validateAndCreate($request->all()));

        return back();
    }
}
