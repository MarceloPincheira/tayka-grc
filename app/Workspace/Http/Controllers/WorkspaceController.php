<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use App\Workspace\Data\AuditFiltersData;
use App\Workspace\Data\SystemEventFiltersData;
use App\Workspace\Queries\AuditEventsQuery;
use App\Workspace\Queries\DashboardQuery;
use App\Workspace\Queries\InboxQuery;
use App\Workspace\Queries\PersonalWorkQuery;
use App\Workspace\Queries\Scope;
use App\Workspace\Queries\SystemEventsQuery;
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
        $profiles = [];
        if ($actor->hasRole('oficial')) {
            $profiles['osi'] = 'Oficial de seguridad';
        }
        if ($companies->isNotEmpty()) {
            $profiles['direccion'] = 'Dirección';
        }
        if ($actor->allows('view', 'audits') || Scope::hasCompanies($actor, 'audits')) {
            $profiles['auditor'] = 'Auditoría';
        }
        $profiles['responsable'] = 'Responsable';
        $perspective = $request->query('perspective', array_key_first($profiles));
        abort_unless(is_string($perspective) && isset($profiles[$perspective]), 403);
        $data = $companies->isEmpty() ? [] : $dashboard->read($actor, $companies, $filter);

        return Inertia::render('Workspace/Home', [
            'profiles' => $profiles,
            'perspective' => $perspective,
            'partial' => ! $actor->allows('view', 'dashboard') || ! $actor->allows('view', 'control'),
            'deliveries' => $perspective === 'responsable' ? app(PersonalWorkQuery::class)->pending($actor) : [],
            'companies' => $companies,
            'filter' => $filter,
            'inbox' => $inbox->recent($actor),
        ] + $data);
    }

    public function work(Request $request, PersonalWorkQuery $query): Response
    {
        $items = $query->pending($request->user());
        Audit::record('work.read', 'workspace', 'personal', ['count' => count($items)]);

        return Inertia::render('Workspace/MyWork', [
            'items' => $items,
            'today' => today()->toDateString(),
        ]);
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
        $filters = AuditFiltersData::validateAndCreate($request->query());
        $rows = $events->page($request->user(), $filters);
        Audit::record('audit.read', 'audit_events', 'list', ['page' => $rows->currentPage()]);

        return Inertia::render('Workspace/Audit', compact('rows', 'filters'));
    }

    public function systemEvents(Request $request, SystemEventsQuery $events): Response
    {
        $actor = $request->user();
        abort_unless($actor->allows('view', 'audit_events'), 403);
        $filters = SystemEventFiltersData::validateAndCreate($request->query());
        $canInspect = $actor->hasRole('oficial');
        $rows = $events->page($filters, $canInspect);
        Audit::record('system_events.read', 'system_events', 'list', ['page' => $rows->currentPage()]);

        return Inertia::render('Workspace/SystemEvents', compact('rows', 'filters', 'canInspect'));
    }
}
