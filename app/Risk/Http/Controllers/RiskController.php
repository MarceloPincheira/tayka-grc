<?php

namespace App\Risk\Http\Controllers;

use App\Risk\Actions\AssessRisk;
use App\Risk\Actions\CaseReports;
use App\Risk\Actions\RecordRiskDecision;
use App\Risk\Actions\RiskRegistration;
use App\Risk\Actions\Treatment;
use App\Risk\Data\ActionData;
use App\Risk\Data\ActionProgressData;
use App\Risk\Data\AssessmentData;
use App\Risk\Data\CaseReportData;
use App\Risk\Data\RiskData;
use App\Risk\Data\RiskOwnerData;
use App\Risk\Data\RiskTitleData;
use App\Risk\Queries\RiskQuery;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class RiskController
{
    public function __construct(private Treatment $treatment, private CaseReports $cases) {}

    public function index(Request $request, RiskQuery $query, string $resource): Response
    {
        $filters = $request->validate([
            'id' => 'sometimes|integer|min:1',
            'control' => $resource === 'risks' ? 'sometimes|integer|min:1' : 'exclude',
        ]);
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
        $report = CaseReportData::validateAndCreate($request->only('name', 'company_id'));
        $this->cases->register($user, $resource, $report, $request->all());

        return back();
    }

    public function rename(
        Request $request,
        RiskRegistration $registration,
        int $id,
        string $resource,
    ): RedirectResponse {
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

    public function decide(Request $request, int $id, RecordRiskDecision $decision): RedirectResponse
    {
        $decision->execute($request->user(), $id, $request->all());

        return back();
    }

    public function link(Request $request, int $id): RedirectResponse
    {
        $input = $request->only('origin_type', 'origin_id', 'effect');
        $this->treatment->linkExisting($request->user(), $id, $input);

        return back();
    }

    public function progress(Request $request, int $id): RedirectResponse
    {
        $this->treatment->progress($request->user(), $id, ActionProgressData::validateAndCreate($request->all()));

        return back();
    }

    public function finding(Request $request, int $id): RedirectResponse
    {
        $this->cases->finding($request->user(), $id, $request->only('name', 'kind', 'versions', 'source', 'released'));

        return back();
    }

    public function release(Request $request, int $id): RedirectResponse
    {
        $request->validate(['released' => 'required|boolean']);
        $this->cases->release($request->user(), $id, $request->boolean('released'));

        return back();
    }

    public function followUp(Request $request, int $id): RedirectResponse
    {
        $this->cases->followUp($request->user(), 'incidents', $id, $request->all());

        return back();
    }

    public function followUpFinding(Request $request, int $id): RedirectResponse
    {
        $this->cases->followUp($request->user(), 'findings', $id, $request->all());

        return back();
    }

    public function closeAudit(Request $request, int $id): RedirectResponse
    {
        $this->cases->closeAudit($request->user(), $id);

        return back();
    }

    public function auditor(Request $request, int $id): RedirectResponse
    {
        $this->cases->changeReader($request->user(), $id, $request->only('reader_id', 'revoke'));

        return back();
    }
}
