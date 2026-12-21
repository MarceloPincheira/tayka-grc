<?php

namespace App\Workspace\Http\Controllers;

use App\Compliance\Policies\EvidencePolicy;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use App\Workspace\Queries\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

final class CommunicationController
{
    public const TYPES = ['risks', 'findings', 'controls', 'evidence_requests', 'actions'];

    public static function topics(User $actor, int $company, ?string $resource = null, ?int $object = null): array
    {
        $topics = [];
        foreach (self::TYPES as $type) {
            if ($resource !== null && $resource !== $type) {
                continue;
            }
            $query = DB::table($type)->when($object !== null, fn ($q) => $q->where('id', $object));
            if ($type === 'controls') {
                $query->whereIn('id', DB::table('control_decisions as d')->join('control_scopes as s', 's.id', 'd.scope_id')->where('s.company_id', $company)->select('control_id'));
            } else {
                $query->where('company_id', $company);
            }
            foreach ($query->get() as $row) {
                $allowed = match ($type) {
                    'controls' => $actor->allows('view', 'control', $row->id, $company),
                    'findings' => $actor->allows('view', 'audits', $row->audit_id, $company),
                    'evidence_requests' => EvidencePolicy::owns($actor, $row) || $actor->allows('view', 'evidence', $row->id, $company),
                    default => $actor->allows('view', $type, $row->id, $company)
                };
                if ($allowed) {
                    $topics[$type.':'.$row->id] = $row->name ?? $row->title;
                }
            }
        }

        return $topics;
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        $companies = Scope::companies($actor, 'communication');
        $company = $request->integer('company') ?: $companies->first()?->id;
        $officer = $actor->hasRole('oficial');
        abort_unless($company ? $companies->contains('id', $company) : $officer, 403);
        $settings = DB::table('channels')->where('company_id', $company)->first() ?? ['chat' => false, 'slack' => false];
        $topics = $company ? self::topics($actor, $company) : [];
        $entries = DB::table('discussion_entries as e')->join('users as u', 'u.id', 'e.user_id')
            ->where('e.company_id', $company)->when(! $officer, fn ($q) => $q->where('e.kind', '!=', 'private'))
            ->orderByDesc('e.id')->get(['e.*', 'u.name as author'])
            ->filter(fn ($item) => isset($topics[$item->resource.':'.$item->object_id]));
        $chat = $entries->where('kind', '!=', 'private')->values();
        $notes = $entries->where('kind', 'private')->values();
        $writable = $company && $actor->allows('manage', 'communication', null, $company);
        Audit::record('communications.read', 'company', $company ?? 'none', ['private' => $officer]);

        return Inertia::render('Workspace/Communication', compact('companies', 'company', 'officer', 'settings', 'topics', 'chat', 'notes', 'writable'));
    }

    public function configure(Request $request, int $company)
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        abort_unless(DB::table('companies')->where('id', $company)->exists(), 404);
        $data = $request->validate(['chat' => 'required|boolean', 'slack' => 'required|boolean']);
        DB::transaction(function () use ($company, $data) {
            DB::table('channels')->upsert([['company_id' => $company] + $data], ['company_id'], ['chat', 'slack']);
            Audit::record('channels.updated', 'company', $company, $data);
        });

        return back()->with('success', 'Canales actualizados.');
    }

    public function post(Request $request, int $company)
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'communication', null, $company), 403);
        $data = $request->validate([
            'resource' => ['required', Rule::in(self::TYPES)], 'object_id' => 'required|integer|min:1',
            'body' => 'required|string|max:6000', 'kind' => 'required|in:private,chat,slack',
            'slack_url' => ['exclude_unless:kind,slack', 'required', 'url:https', 'max:1500', 'regex:~^https://[a-z0-9][a-z0-9-]*\.slack\.com/archives/[a-zA-Z0-9]+/p[0-9]+(?:\?[^#\s]*)?$~D'],
            'remind_on' => 'exclude_unless:kind,slack|nullable|date_format:Y-m-d|after_or_equal:today',
        ]);
        abort_unless(isset(self::topics($actor, $company, $data['resource'], (int) $data['object_id'])[$data['resource'].':'.$data['object_id']]), 403);
        DB::transaction(function () use ($data, $company, $actor) {
            $channel = DB::table('channels')->where('company_id', $company)->lockForUpdate()->first();
            $kind = $data['kind'];
            abort_unless($kind === 'private' ? $actor->hasRole('oficial') : (bool) ($channel->{$kind} ?? false), 403);
            $id = DB::table('discussion_entries')->insertGetId($data + ['company_id' => $company, 'user_id' => $actor->id]);
            Audit::record('discussion.'.$kind, 'discussion_entries', $id, ['resource' => $data['resource'], 'company_id' => $company]);
        });

        return back()->with('success', 'Entrada registrada.');
    }

    public static function remind(): void
    {
        DB::table('discussion_entries')->where('kind', 'slack')->where('remind_on', '<=', today()->toDateString())
            ->orderBy('id')->chunkById(100, function ($items) {
                foreach ($items as $entry) {
                    $actor = User::find($entry->user_id);
                    if ($actor?->allows('view', 'communication', null, $entry->company_id)
                        && isset(self::topics($actor, $entry->company_id, $entry->resource, $entry->object_id)[$entry->resource.':'.$entry->object_id])) {
                        Inbox::send($actor->id, 'slack.'.$entry->id, 'Revisar compromiso de Slack del '.$entry->remind_on, '/comunicaciones?company='.$entry->company_id.'&entry='.$entry->id);
                    }
                }
            });
    }
}
