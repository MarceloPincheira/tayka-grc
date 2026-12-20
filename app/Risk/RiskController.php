<?php

namespace App\Risk;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class RiskController
{
    public function __construct(private RiskPolicy $policy, private Treatment $treatment, private CaseReports $cases) {}

    public function index(Request $request, RiskQuery $query, string $resource): Response
    {
        $filters = $request->validate(['id' => 'sometimes|integer|min:1', 'control' => $resource === 'risks' ? 'sometimes|integer|min:1' : 'exclude']);
        $page = $query->page($request->user(), $resource, $filters['id'] ?? null, $filters['control'] ?? null);
        Audit::record('registro.consulta', $resource, $filters['id'] ?? 'lista', $filters);

        return Inertia::render('Risk/Index', $page + ['filters' => $filters, 'today' => today()->toDateString()]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $user = $request->user();
        $base = $request->validate(['name' => 'required|string|max:255', 'company_id' => 'required|integer|min:1']);
        $company = (int) $base['company_id'];
        abort_unless($user->allows('manage', $resource, null, $company) && DB::table('companies')->where('id', $company)->exists(), 403);
        DB::transaction(function () use ($request, $resource, $user, $base) {
            match ($resource) {
                'risks' => $this->register($user, $request, $base),
                'actions' => $this->treatment->create($user, $base + $request->validate([
                    'owner_id' => 'required|integer', 'due_on' => 'required|date_format:Y-m-d',
                    'origin_type' => 'nullable|required_with:origin_id|in:risk,incident,finding,topic',
                    'origin_id' => 'nullable|required_with:origin_type|integer|min:1', 'effect' => 'nullable|string|max:5000',
                ])),
                'audits' => $this->cases->audit($user, $request, $base),
                'incidents' => $this->cases->incident($user, $request, $base),
                default => abort(404),
            };
        });

        return back();
    }

    private function register(User $user, Request $request, array $base): void
    {
        $data = $request->validate([
            'owner_id' => 'required|integer', 'asset_id' => 'required|integer',
            'threat' => 'required|string|max:5000', 'vulnerability' => 'required|string|max:5000',
            'controls' => 'array|list|max:200', 'controls.*' => 'integer|distinct',
        ]);
        $company = (int) $base['company_id'];
        $this->policy->ensureOwner($data['owner_id']);
        $this->policy->inventory($user, 'assets', $data['asset_id'], $company);
        $controls = $data['controls'] ?? [];
        unset($data['controls']);
        $id = DB::table('risks')->insertGetId($base + $data + ['created_at' => now(), 'updated_at' => now()]);
        foreach ($controls as $control) {
            $this->policy->control($user, $control, $company);
            DB::table('risk_controls')->insert(['risk_id' => $id, 'control_id' => $control]);
        }
        Audit::record('riesgo.registrado', 'risks', $id, ['controls' => $controls, 'owner_id' => $data['owner_id']]);
    }

    public function assess(Request $request, AssessRisk $action, int $id): RedirectResponse
    {
        $action->execute($request->user(), $id, AssessmentData::validateAndCreate($request->all()));

        return back();
    }

    public function decide(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $id, $request) {
            $risk = $this->policy->manage($user, 'risks', $id);
            $data = $request->validate([
                'kind' => 'required|in:aceptacion,excepcion', 'conditions' => 'required|string|max:5000',
                'limits' => 'required|string|max:5000', 'compensation' => 'required_if:kind,excepcion|nullable|string|max:5000',
                'review_on' => 'required_if:kind,excepcion|nullable|date_format:Y-m-d|after_or_equal:today',
                'expires_on' => 'nullable|date_format:Y-m-d|after_or_equal:today'.($request->filled('review_on') ? '|after_or_equal:review_on' : ''),
            ]);
            $review = $data['kind'] === 'excepcion';
            $decision = DB::table('risk_decisions')->insertGetId($data + [
                'user_id' => $user->id, 'risk_id' => $id, 'status' => $review ? 'pendiente' : 'vigente', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($review) {
                $details = implode("\n", [$risk->name, $data['conditions'], 'Límites · '.$data['limits'], 'Controles compensatorios · '.$data['compensation'],
                    'Revisión · '.$data['review_on'], 'Vencimiento · '.($data['expires_on'] ?? 'Sin plazo')]);
                $topic = Committee::propose('exception', $decision, "Excepción #$decision para el riesgo #$id", $details);
                DB::table('risk_decisions')->where('id', $decision)->update(['topic_id' => $topic->id]);
            }
            Audit::record('riesgo.decision', 'risk_decisions', $decision, ['risk_id' => $id, 'kind' => $data['kind']]);
        });

        return back();
    }

    public function link(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $action = $this->policy->manage($request->user(), 'actions', $id);
            $this->treatment->link($request->user(), $action, $request->validate([
                'origin_type' => 'required|in:risk,incident,finding,topic', 'origin_id' => 'required|integer|min:1',
                'effect' => 'nullable|string|max:5000',
            ]));
        });

        return back();
    }

    public function progress(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = $request->user();
            $action = $this->policy->manage($user, 'actions', $id);
            $data = $request->validate([
                'progress' => 'required|integer|between:0,100', 'owner_id' => 'required|integer', 'due_on' => 'required|date_format:Y-m-d',
                'versions' => 'required_if:progress,100|array|list|max:200', 'versions.*' => 'integer|distinct',
            ]);
            $this->policy->ensureOwner($data['owner_id']);
            $data['versions'] = $this->policy->attach($user, $action->company_id, $data['versions'] ?? [], $action->versions);
            DB::table('actions')->where('id', $id)->update($data + ['updated_at' => now()]);
            Audit::record('accion.avance', 'actions', $id, $data);
            Treatment::checkCommitments($id);
        });

        return back();
    }

    public function finding(Request $request, int $id): RedirectResponse
    {
        DB::transaction(fn () => $this->cases->finding($request, $id));

        return back();
    }

    public function followUp(Request $request, int $id): RedirectResponse
    {
        DB::transaction(fn () => $this->cases->followUp($request, 'incidents', $id));

        return back();
    }

    public function followUpFinding(Request $request, int $id): RedirectResponse
    {
        DB::transaction(fn () => $this->cases->followUp($request, 'findings', $id));

        return back();
    }

    public function auditor(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $audit = $this->policy->manage($request->user(), 'audits', $id);
            $data = $request->validate(['reader_id' => 'required|integer|min:1', 'revoke' => 'required|boolean']);
            $this->cases->authorizeReader($request->user(), $audit, $data['reader_id'], (bool) $data['revoke']);
        });

        return back();
    }
}
