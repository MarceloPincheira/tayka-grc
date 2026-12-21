<?php

namespace App\Risk\Http\Controllers;

use App\Risk\Actions\ManageRiskCycle;
use App\Risk\Data\RiskCycleData;
use App\Risk\Data\RiskReviewData;
use App\Risk\Queries\RiskCycleQuery;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class RiskCycleController
{
    public function __construct(private RiskCycleQuery $query, private ManageRiskCycle $action) {}

    public function index(Request $request): Response
    {
        $input = $request->validate(['repetir' => 'sometimes|integer|min:1']);
        $page = $this->query->index($request->user(), $input['repetir'] ?? null);
        Audit::record('ciclo_riesgo.consulta', 'risk_cycles', 'lista');

        return Inertia::render('Risk/Cycles', $page);
    }

    public function show(Request $request, int $id): Response
    {
        $page = $this->query->detail($request->user(), $id);
        $print = $request->boolean('imprimir');
        Audit::record($print ? 'ciclo_riesgo.informe' : 'ciclo_riesgo.consulta', 'risk_cycles', $id);

        return Inertia::render('Risk/Cycle', $page + ['print' => $print]);
    }

    public function store(Request $request): RedirectResponse
    {
        $id = $this->action->create($request->user(), RiskCycleData::validateAndCreate($request->all()));

        return redirect('/riesgos/ciclos/'.$id);
    }

    public function review(Request $request, int $id, int $risk): RedirectResponse
    {
        $this->action->review($request->user(), $id, $risk, RiskReviewData::validateAndCreate($request->all()));

        return back();
    }

    public function close(Request $request, int $id): RedirectResponse
    {
        $this->action->close($request->user(), $id);

        return back();
    }
}
