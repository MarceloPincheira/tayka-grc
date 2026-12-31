<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Workspace\Actions\ManageCommunications;
use App\Workspace\Data\DiscussionData;
use App\Workspace\Queries\CommunicationQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CommunicationController
{
    public function index(Request $request, CommunicationQuery $query): Response
    {
        $page = $query->page($request->user(), $request->integer('company') ?: null);
        Audit::record('communications.read', 'company', $page['company'] ?? 'none', ['private' => $page['officer']]);

        return Inertia::render('Workspace/Communication', $page);
    }

    public function configure(Request $request, int $company, ManageCommunications $action): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        $action->configure($company, $request->only('chat', 'slack'));

        return back()->with('success', 'Canales actualizados.');
    }

    public function post(Request $request, int $company, ManageCommunications $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'communication', null, $company, 'communication.post'), 403);
        $action->post($actor, $company, DiscussionData::validateAndCreate($request->all()));

        return back()->with('success', 'Entrada registrada.');
    }
}
