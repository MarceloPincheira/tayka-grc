<?php

namespace App\Workspace;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class WorkspaceController
{
    public function home(Request $r)
    {
        $user = $r->user();
        $filter = $r->validate(['critical' => 'nullable|integer|between:1,100', 'company' => 'nullable|integer', 'country' => 'nullable|string|max:120', 'scope' => 'nullable|integer', 'from' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d'.($r->filled('from') ? '|after_or_equal:from' : '')]);
        $inbox = DB::table('inbox_messages')->where('user_id', $user->id)->whereNull('read_at')->latest('id')->limit(5)->get(['id', 'message', 'url', 'created_at']);
        $companies = Scope::companies($user, 'dashboard');
        $data = $companies->isEmpty() ? [] : (new DashboardQuery)->read($user, $companies, $filter);

        return Inertia::render('Workspace/Home', compact('companies', 'filter', 'inbox') + $data);
    }

    public function inbox(Request $r)
    {
        $messages = DB::table('inbox_messages')->where('user_id', $r->user()->id)
            ->when($r->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('id')->select('id', 'message', 'url', 'created_at', 'read_at')->simplePaginate(30)->withQueryString();

        return Inertia::render('Workspace/Inbox', ['messages' => $messages, 'unread' => $r->boolean('unread')]);
    }

    public function read(Request $r, int $id)
    {
        DB::transaction(function () use ($r, $id) {
            $q = DB::table('inbox_messages')->where('id', $id)->where('user_id', $r->user()->id);
            abort_unless($q->exists(), 404);
            if ($q->whereNull('read_at')->update(['read_at' => now()])) {
                Audit::record('notice.read', 'notice', $id);
            }
        });

        return back();
    }

    public function audit(Request $r)
    {
        abort_unless($r->user()->allows('view', 'audit_events'), 403);
        $filters = $r->validate(['event' => 'nullable|string|max:80', 'actor' => 'nullable|integer', 'object' => 'nullable|string|max:100']);
        $rows = DB::table('audit_events as a')->leftJoin('users as u', 'a.user_id', 'u.id')
            ->when($filters['event'] ?? null, fn ($q, $v) => $q->where('a.event', 'ilike', '%'.$v.'%'))
            ->when($filters['actor'] ?? null, fn ($q, $v) => $q->where('a.user_id', $v))
            ->when($filters['object'] ?? null, fn ($q, $v) => $q->where('a.object_id', $v))
            ->select('a.*', 'u.name as actor')->orderByDesc('a.id')->simplePaginate(40)->withQueryString();
        Audit::record('audit.read', 'audit_events', 'list', ['page' => $rows->currentPage()]);

        return Inertia::render('Workspace/Audit', compact('rows', 'filters'));
    }
}
