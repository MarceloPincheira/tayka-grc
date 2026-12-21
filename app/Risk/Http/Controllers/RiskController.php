<?php

namespace App\Risk\Http\Controllers;

use App\Risk\Actions\AssessRisk;
use App\Risk\Actions\CaseReports;
use App\Risk\Actions\Committee;
use App\Risk\Actions\RiskRegistration;
use App\Risk\Actions\Treatment;
use App\Risk\Data\ActionData;
use App\Risk\Data\ActionProgressData;
use App\Risk\Data\AssessmentData;
use App\Risk\Data\RiskData;
use App\Risk\Data\RiskOwnerData;
use App\Risk\Data\RiskTitleData;
use App\Risk\Policies\RiskPolicy;
use App\Risk\Queries\RiskQuery;
use App\Support\Services\Audit;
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

    public function store(Request $request, RiskRegistration $registration, string $resource): RedirectResponse
    {
        $user = $request->user();
        if ($resource === 'risks') {
            $registration->register($user, RiskData::validateAndCreate($request->all()));

            return back();
        }
        if ($resource === 'actions') {
            $this->treatment->create($user, ActionData::validateAndCreate($request->all()));

            return back();
        }
        $base = $request->validate(['name' => 'required|string|max:255', 'company_id' => 'required|integer|min:1']);
        $company = (int) $base['company_id'];
        abort_unless($user->allows('manage', $resource, null, $company) && DB::table('companies')->where('id', $company)->exists(), 403);
        DB::transaction(function () use ($request, $resource, $user, $base) {
            match ($resource) {
                'audits' => $this->cases->audit($user, $request, $base),
                'incidents' => $this->cases->incident($user, $request, $base),
                default => abort(404),
            };
        });

        return back();
    }

    public function rename(Request $request, RiskRegistration $registration, int $id, string $resource): RedirectResponse
    {
        $registration->rename($request->user(), $resource, $id, RiskTitleData::validateAndCreate($request->all()));

        return back();
    }

    public function assignOwner(Request $request, RiskRegistration $registration, int $id): RedirectResponse
    {
        $registration->assignOwner($request->user(), $id, RiskOwnerData::validateAndCreate($request->all()));

        return back();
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
        $this->treatment->progress($request->user(), $id, ActionProgressData::validateAndCreate($request->all()));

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
