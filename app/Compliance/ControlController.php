<?php

namespace App\Compliance;

use App\Support\Audit;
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
        $cells = collect($matrix)->flatMap(fn ($row) => $row['cells']);
        $visibleScopes = DB::table('control_scopes')->orderByDesc('period_from')
            ->get(['id', 'company_id', 'service', 'period_from', 'period_until', 'processes', 'stakeholders', 'needs', 'cis_group', 'cis_edition'])
            ->filter(fn ($s) => $manage || $cells->contains('scope_id', $s->id) || $user->allows('view', 'control', null, $s->company_id))->values();
        $companies = DB::table('companies')->orderBy('name')->get(['id', 'name', 'country'])
            ->filter(fn ($c) => $manage || $visibleScopes->contains('company_id', $c->id) || $user->allows('view', 'control', null, $c->id))->values();
        abort_unless($manage || $companies->count() || $user->allows('view', 'control'), 403);
        $editable = $manage || $cells->contains('editable', true);
        $obligations = DB::table('legal_obligations as l')->join('users as o', 'o.id', 'l.owner_id')
            ->whereIn('l.decision_id', $cells->pluck('id'))->orderByDesc('l.id')->get(['l.*', 'o.name as owner']);
        $permitted = DocumentPolicy::permitted($user, $obligations->pluck('version_id'));
        foreach ($obligations as $obligation) {
            if (! isset($permitted[$obligation->version_id])) {
                $obligation->version_id = null;
            }
        }
        $assets = $manage ? DB::table('assets')->get(['id', 'company_id', 'name'])
            ->filter(fn ($asset) => $user->allows('view', 'inventory', $asset->id, $asset->company_id))->values() : collect();
        $policies = DocumentPolicy::current()->get()->filter(fn ($v) => DocumentPolicy::download($user, $v))
            ->map(fn ($v) => ['id' => $v->id, 'title' => $v->title, 'company_id' => $v->company_id, 'number' => $v->number])->values();
        $evidence = $manage ? Coverage::valid(today()->toDateString())
            ->get(['v.title', 'v.id as version_id', 'v.number', 'r.period_from', 'r.period_until', 'r.id', 'r.company_id', 'r.owner_id'])
            ->filter(fn ($v) => EvidencePolicy::file($user, $v))
            ->map(fn ($v) => ['id' => $v->version_id, 'title' => $v->title, 'company_id' => $v->company_id, 'number' => $v->number,
                'period_from' => $v->period_from, 'period_until' => $v->period_until])->values() : [];
        Audit::record('control.view', 'control', $company ?? 'group', $filters);

        return Inertia::render('Compliance/Controls', [
            'filters' => $filters, 'manage' => $manage, 'matrix' => $matrix, ...Coverage::metrics($matrix),
            'companies' => $companies,
            'users' => $editable ? Participants::eligible()->orderBy('name')->get(['id', 'name'])->map(fn ($u) => $u->only('id', 'name')) : [],
            'editions' => $manage ? DB::table('control_editions as e')->join('controls as c', 'c.id', 'e.control_id')
                ->orderBy('e.id')->get(['e.*', 'c.name', 'c.code']) : [],
            'links' => $manage ? DB::table('control_equivalents')->get() : [],
            'scopes' => $visibleScopes, 'obligations' => $obligations, 'policies' => $policies, 'today' => today()->toDateString(),
            'can_committee' => $user->hasAnyRole(['oficial', 'comite']), 'can_risk' => $user->allows('view', 'risks'),
            'assets' => $assets,
            'benchmarks' => DB::table('benchmarks')->whereIn('asset_id', $assets->pluck('id'))->orderByDesc('id')->get(),
            'evidence' => $evidence,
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

    public function scope(Request $request): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $data = $request->validate(['company_id' => 'required|integer|exists:companies,id', 'service' => 'required|string|max:255',
            'processes' => 'required|string|max:4000', 'stakeholders' => 'required|string|max:4000', 'needs' => 'required|string|max:4000',
            'period_from' => 'required|date_format:Y-m-d', 'period_until' => 'required|date_format:Y-m-d|after_or_equal:period_from',
            'cis_group' => 'nullable|required_with:cis_edition|integer|between:1,3', 'cis_edition' => 'nullable|required_with:cis_group|string|max:80']);
        DB::transaction(function () use ($data) {
            $id = DB::table('control_scopes')->insertOrIgnore($data);
            if (! $id) {
                throw ValidationException::withMessages(['service' => 'Este alcance ya existe para el período.']);
            }
            Audit::record('scope.create', 'company', $data['company_id'], $data);
        });

        return back();
    }

    public function decide(Request $request): RedirectResponse
    {
        abort_unless($request->user()->allows('manage', 'control'), 403);
        $data = $request->validate(['scope_id' => 'required|integer|exists:control_scopes,id', 'edition_id' => 'required|integer|exists:control_editions,id',
            'applicable' => 'required|boolean', 'justification' => 'required|string|max:4000',
            'owner_id' => 'nullable|integer|exists:users,id,active,true', 'review_on' => 'nullable|date_format:Y-m-d']);
        DB::transaction(function () use ($data, $request) {
            $edition = DB::table('control_editions')->where('id', $data['edition_id'])->firstOrFail();
            $scope = DB::table('control_scopes')->lockForUpdate()->where('id', $data['scope_id'])->firstOrFail();
            if ($edition->framework === 'cis' && $edition->edition !== $scope->cis_edition) {
                throw ValidationException::withMessages(['edition_id' => 'La edición de CIS no coincide con el alcance.']);
            }
            $data['owner_id'] ??= $request->user()->id;
            Participants::require($data['owner_id']);
            $data['review_on'] ??= $scope->period_until;
            $new = DB::table('control_decisions')->insertOrIgnore($data + ['control_id' => $edition->control_id, 'author_id' => $request->user()->id, 'created_at' => now()]);
            if (! $new) {
                throw ValidationException::withMessages(['scope_id' => 'Ya hay una decisión para este control y alcance.']);
            }
            Audit::record('control.decision', 'control', $edition->control_id, $data);
        });

        return back();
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
            $file = DocumentPolicy::versions()->where('v.id', $version)->first();
            if (! $file || ! DocumentPolicy::download($request->user(), $file)) {
                throw ValidationException::withMessages(['version_id' => 'Selecciona una versión disponible.']);
            }
            $source = Coverage::valid(today()->toDateString())->where('v.id', $version)
                ->join('control_decisions as d', 'r.decision_id', 'd.id')->join('control_scopes as s', 's.id', 'd.scope_id')
                ->where('v.company_id', $target->company_id)->where('s.service', $target->service)
                ->where('r.period_from', '<=', $target->period_from)
                ->where('r.period_until', '>=', min(today()->toDateString(), $target->period_until))->value('d.control_id');
            if (! $source || ($source !== $target->control_id && ! DB::table('control_equivalents')
                ->where('control_id', min($source, $target->control_id))->where('equivalent_id', max($source, $target->control_id))->exists())) {
                throw ValidationException::withMessages(['version_id' => 'Verifique la correspondencia, el servicio, la empresa y el período cubierto.']);
            }
            DB::table('control_support')->insertOrIgnore(['decision_id' => $id, 'version_id' => $version, 'created_at' => now()]);
            Audit::record('control.reuse', 'control_decision', $id, ['version_id' => $version]);
        });

        return back();
    }

    public function assess(Request $request, int $id): RedirectResponse
    {
        $decision = Coverage::decisions()->where('d.id', $id)->where('applicable', true)->firstOrFail();
        abort_unless($request->user()->allows('update', 'control', $decision->control_id, $decision->company_id), 403);
        $data = $request->validate(['owner_id' => 'required|integer|exists:users,id,active,true', 'implemented' => 'required|boolean',
            'measure' => 'required|string|max:4000', 'justification' => 'required|string|max:4000',
            'current_level' => 'nullable|required_with:target_level|integer|between:0,5',
            'target_level' => 'nullable|required_with:current_level|integer|between:0,5',
            'document_version_id' => 'nullable|integer', 'version_id' => 'nullable|required_with:current_level|integer']);
        DB::transaction(function () use ($data, $request, $id) {
            Participants::require($data['owner_id']);
            if (isset($data['version_id'])) {
                Coverage::requireSupport($request->user(), $id, (int) $data['version_id']);
            }
            if (isset($data['document_version_id'])) {
                $policy = DocumentPolicy::current()->where('v.id', $data['document_version_id'])->first();
                if (! $policy || ! DocumentPolicy::download($request->user(), $policy)) {
                    throw ValidationException::withMessages(['document_version_id' => 'Selecciona un documento publicado y vigente al que tengas acceso.']);
                }
            }
            $assessment = DB::table('control_assessments')->insertGetId($data + ['decision_id' => $id, 'author_id' => $request->user()->id, 'created_at' => now()]);
            Audit::record('control.assess', 'control_decision', $id, ['assessment_id' => $assessment]);
        });

        return back();
    }
}
