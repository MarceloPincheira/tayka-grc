<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use App\Workspace\Queries\DashboardQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class WorkspaceController
{
    public function home(Request $r)
    {
        $user = $r->user();
        $filter = $r->validate(['critical' => 'nullable|integer|between:1,100', 'company' => 'nullable|integer', 'country' => 'nullable|string|max:120', 'scope' => 'nullable|integer', 'from' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d'.($r->filled('from') ? '|after_or_equal:from' : '')]);
        $inbox = Inbox::visible($user, true)->latest('id')->limit(5)->get(['id', 'message', 'url', 'created_at']);
        $companies = Scope::companies($user, 'dashboard');
        $data = $companies->isEmpty() ? [] : (new DashboardQuery)->read($user, $companies, $filter);

        return Inertia::render('Workspace/Home', compact('companies', 'filter', 'inbox') + $data);
    }

    public function inbox(Request $r)
    {
        $messages = Inbox::visible($r->user(), $r->boolean('unread'))
            ->orderByDesc('id')->select('id', 'message', 'url', 'created_at', 'read_at')->simplePaginate(30)->withQueryString();

        return Inertia::render('Workspace/Inbox', ['messages' => $messages, 'unread' => $r->boolean('unread')]);
    }

    public function notifications(Request $r): JsonResponse
    {
        $visible = Inbox::visible($r->user());

        return response()->json([
            'messages' => (clone $visible)->latest('id')->limit(3)->get(['id', 'message', 'created_at', 'read_at']),
            'unread' => $visible->whereNull('read_at')->count(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function open(Request $r, int $id): RedirectResponse
    {
        return redirect(Inbox::read($r->user(), $id));
    }

    public function read(Request $r, int $id): RedirectResponse
    {
        Inbox::read($r->user(), $id);

        return back();
    }

    public function audit(Request $r)
    {
        abort_unless($r->user()->allows('view', 'audit_events'), 403);
        $filters = $r->validate(['event' => 'nullable|string|max:80', 'actor' => 'nullable|integer', 'object' => 'nullable|string|max:100', 'type' => 'nullable|string|max:255']);
        $rows = DB::table('audit_events as a')->leftJoin('users as u', 'a.user_id', 'u.id')
            ->when($filters['event'] ?? null, fn ($q, $v) => $q->where('a.event', 'ilike', '%'.$v.'%'))
            ->when($filters['actor'] ?? null, fn ($q, $v) => $q->where('a.user_id', $v))
            ->when(filled($filters['object'] ?? null), fn ($q) => $q->where('a.object_id', $filters['object']))
            ->when(filled($filters['type'] ?? null), fn ($q) => $q->where('a.object_type', $filters['type']))
            ->select('a.*', 'u.name as actor')->orderByDesc('a.id')->simplePaginate(40)->withQueryString();
        Audit::record('audit.read', 'audit_events', 'list', ['page' => $rows->currentPage()]);

        return Inertia::render('Workspace/Audit', compact('rows', 'filters'));
    }
}
