<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use App\Workspace\Queries\AuditEventsQuery;
use App\Workspace\Queries\DashboardQuery;
use App\Workspace\Queries\InboxQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class WorkspaceController
{
    public function home(Request $request, DashboardQuery $dashboard, InboxQuery $inbox): Response
    {
        $actor = $request->user();
        $filter = $request->validate([
            'critical' => 'nullable|integer|between:1,100',
            'company' => 'nullable|integer',
            'country' => 'nullable|string|max:120',
            'scope' => 'nullable|integer',
            'from' => 'nullable|date_format:Y-m-d',
            'until' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
        ]);
        $companies = Scope::companies($actor, 'dashboard');
        $data = $companies->isEmpty() ? [] : $dashboard->read($actor, $companies, $filter);

        return Inertia::render('Workspace/Home', [
            'companies' => $companies,
            'filter' => $filter,
            'inbox' => $inbox->recent($actor),
        ] + $data);
    }

    public function inbox(Request $request, InboxQuery $inbox): Response
    {
        $unread = $request->boolean('unread');

        return Inertia::render('Workspace/Inbox', [
            'messages' => $inbox->page($request->user(), $unread),
            'unread' => $unread,
        ]);
    }

    public function notifications(Request $request, InboxQuery $inbox): JsonResponse
    {
        return response()->json($inbox->notifications($request->user()))
            ->header('Cache-Control', 'private, no-store');
    }

    public function open(Request $request, int $id): RedirectResponse
    {
        return redirect(Inbox::read($request->user(), $id));
    }

    public function read(Request $request, int $id): RedirectResponse
    {
        Inbox::read($request->user(), $id);

        return back();
    }

    public function audit(Request $request, AuditEventsQuery $events): Response
    {
        abort_unless($request->user()->allows('view', 'audit_events'), 403);
        $filters = $request->validate([
            'event' => 'nullable|string|max:80',
            'actor' => 'nullable|integer',
            'object' => 'nullable|string|max:100',
            'type' => 'nullable|string|max:255',
        ]);
        $rows = $events->page($filters);
        Audit::record('audit.read', 'audit_events', 'list', ['page' => $rows->currentPage()]);

        return Inertia::render('Workspace/Audit', compact('rows', 'filters'));
    }
}
