<?php

namespace App\Risk\Http\Controllers;

use App\Models\User;
use App\Risk\Actions\Committee;
use App\Risk\Models\Topic;
use App\Risk\Policies\RiskPolicy;
use App\Risk\Queries\RiskQuery;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class CommitteeController
{
    private const RESOURCES = ['risks', 'actions', 'incidents', 'audits', 'evidence'];

    private const TYPES = ['risk', 'finding', 'control', 'action', 'exception', 'privilege'];

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole('oficial', 'comite'), 403);
        $officer = $user->hasRole('oficial');
        $meetings = DB::table('committee_meetings')->orderByDesc('starts_at')->get();
        $active = User::where('active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        $topics = Topic::latest('id')->get()->each(function (Topic $topic) use ($user) {
            $topic->can_vote = $topic->status === 'votacion' && $topic->deadline?->isFuture()
                && $user->hasRole('comite') && in_array($user->id, $topic->electorate ?? [], true)
                && ! DB::table('committee_votes')->where(['topic_id' => $topic->id, 'user_id' => $user->id])->exists();
            if ($topic->resolved_at) {
                $topic->votes = DB::table('committee_votes')->where('topic_id', $topic->id)->get();
                $topic->actions = RiskQuery::actions()->join('action_origins as o', 'actions.id', 'o.action_id')
                    ->where(['o.origin_type' => 'topic', 'o.origin_id' => $topic->id])->get()
                    ->filter(fn ($action) => $user->allows('view', 'actions', $action->id, $action->company_id))->values();
                if ($topic->snapshot) {
                    $topic->current = RiskQuery::committeeSummary(RiskQuery::snapshot($topic->snapshot['id']));
                    $topic->snapshot = RiskQuery::committeeSummary($topic->snapshot);
                }
            }
        });
        $minutes = DB::table('committee_minutes')->orderByDesc('id')->get()->each(function (object $item) {
            foreach (['attendees', 'signers', 'agreements'] as $key) {
                $item->$key = json_decode($item->$key, true);
            }
            // Las actas antiguas conservan instantáneas completas. Redactar la salida
            // sin modificar el original firmado ni el respaldo histórico del acuerdo.
            $item->agreements = array_map(function (array $entry) {
                if (isset($entry['snapshot'])) {
                    $entry['snapshot'] = RiskQuery::committeeSummary($entry['snapshot']);
                }

                return $entry;
            }, $item->agreements);
            $item->signatures = DB::table('minute_signatures')->where('minute_id', $item->id)->get();
            $item->amendments = DB::table('minute_amendments')->where('minute_id', $item->id)->get();
        });
        $origins = [];
        if ($officer) {
            foreach (['risk' => 'risks', 'finding' => 'findings', 'control' => 'controls'] as $type => $table) {
                $origins[$type] = DB::table($table)->get(['name', 'id']);
            }
            $origins['action'] = RiskQuery::actions()->where('progress', '<', 100)->orderBy('due_on')->get();
        }
        $reports = DB::table('substitutions')->where('holder_id', $user->id)->whereNotNull('reported_at')->pluck('report')->map(fn ($json) => json_decode($json, true));
        Audit::record('comite.consulta', 'committee_topics', 'agenda');

        return Inertia::render('Risk/Committee', [
            'officer' => $officer, 'member' => $user->hasRole('comite'), 'actor' => $user->id,
            'meetings' => $meetings, 'topics' => $topics, 'minutes' => $minutes, 'origins' => $origins, 'reports' => $reports,
            'officers' => (clone $active)->role('oficial')->pluck('id'),
            'members' => (clone $active)->role('comite')->pluck('id'),
            'users' => $active->orderBy('name')->get(['id', 'name']),
            'resources' => self::RESOURCES,
            'rules' => DB::table('committee_rules')->get()->keyBy('origin_type'),
            'types' => self::TYPES, 'currentTime' => now()->toDateTimeString(),
            'delegations' => DB::table('substitutions')->where('holder_id', $user->id)
                ->get(['id', 'delegate_id', 'starts_at', 'ends_at', 'permissions', 'approved_at', 'revoked_at'])
                ->each(function ($item) {
                    $item->permissions = json_decode($item->permissions, true);
                }),
        ]);
    }

    public function rules(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('comite'), 403);
        $input = $request->validate(['origin_type' => ['required', Rule::in(self::TYPES)], 'quorum' => 'required|integer|min:1|max:32767', 'majority' => 'required|integer|min:51|max:100']);
        DB::transaction(function () use ($input) {
            DB::table('committee_rules')->upsert([$input], ['origin_type'], ['quorum', 'majority']);
            Audit::record('comite.regla', 'committee_rules', $input['origin_type'], $input);
        });

        return back();
    }

    public function revoke(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('oficial'), 403);
        DB::transaction(function () use ($id, $user) {
            $updated = DB::table('substitutions')->where(['id' => $id, 'holder_id' => $user->id])->whereNull('revoked_at')->where('ends_at', '>', now())->update(['revoked_at' => now()]);
            abort_unless($updated === 1, 403);
            Audit::record('suplencia.revocada', 'substitutions', $id);
        });

        return back();
    }

    public function propose(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        $tables = ['risk' => 'risks', 'finding' => 'findings', 'control' => 'controls', 'action' => 'actions'];
        $data = $request->validate(['title' => 'required|string|max:255', 'origin_type' => ['required', Rule::in(array_keys($tables))], 'origin_id' => 'required|integer']);
        $origin = DB::table($tables[$data['origin_type']])->find($data['origin_id']);
        abort_unless(is_object($origin), 404);
        DB::transaction(fn () => Committee::propose($data['origin_type'], $origin->id, $data['title'], $origin->name));

        return back();
    }

    public function topic(Request $request, int $id, string $operation): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasAnyRole('oficial', 'comite'), 403);
        DB::transaction(function () use ($request, $actor, $id, $operation) {
            $topic = Topic::lockForUpdate()->findOrFail($id);
            if ($operation === 'votar') {
                Committee::vote($topic, $actor, $request->validate(['vote' => 'required|in:si,no,abstencion'])['vote']);

                return;
            }
            if ($operation === 'abrir') {
                abort_unless($actor->hasRole('oficial') || $topic->origin_type === 'privilege' || $topic->status === 'pendiente_criterio', 403);
                $rule = DB::table('committee_rules')->where('origin_type', $topic->origin_type)->first();
                $settings = $rule ? (array) $rule : $request->validate(['quorum' => 'required|integer|min:1|max:32767', 'majority' => 'required|integer|min:51|max:100']);
                Committee::open($topic, $settings + $request->validate(['deadline' => 'required|date|after:now', 'meeting_id' => 'nullable|integer|exists:committee_meetings,id']));

                return;
            }
            abort_unless($actor->hasRole('oficial'), 403);
            abort_unless(in_array($topic->status, ['agenda', 'postergado']), 409);
            if ($operation === 'postergar') {
                $topic->update(['status' => 'postergado', 'meeting_id' => null]);
            } else {
                $data = $request->validate(['title' => 'required|string|max:255', 'meeting_id' => 'sometimes|nullable|integer']);
                if (isset($data['meeting_id'])) {
                    Committee::editableMeeting($data['meeting_id']);
                }
                $topic->update($data + ['status' => 'agenda']);
            }
            Audit::record("comite.$operation", 'committee_topics', $id, $topic->getChanges());
        });

        return back();
    }

    public function meeting(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        $data = $request->validate(['name' => 'required|string|max:255', 'starts_at' => 'required|date']);
        DB::transaction(function () use ($data) {
            $id = DB::table('committee_meetings')->insertGetId($data + ['created_at' => now()]);
            Topic::whereNull('meeting_id')->whereIn('status', ['agenda', 'postergado'])->update(['meeting_id' => $id, 'status' => 'agenda']);
            Audit::record('comite.sesion', 'committee_meetings', $id, $data);
        });

        return back();
    }

    public function minutes(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        $members = User::role('comite')->where('active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->pluck('id');
        $data = $request->validate([
            'attendees' => 'required|array|list|min:1', 'attendees.*' => 'integer|distinct|exists:users,id',
            'signers' => 'required|array|list|min:1', 'signers.*' => ['integer', 'distinct', Rule::in($members)],
            'deliberations' => 'required|string|max:10000',
        ]);
        DB::transaction(function () use ($id, $data) {
            $session = DB::table('committee_meetings')->lockForUpdate()->find($id);
            abort_unless(is_object($session), 404);
            $prior = DB::table('committee_minutes')->where('meeting_id', $id)->orderByDesc('version')->first();
            abort_if($prior?->official_at || $session->starts_at > now()->toDateTimeString(), 409);
            abort_if(Topic::where('meeting_id', $id)->whereNull('resolved_at')->exists(), 409);
            Topic::where('urgent', true)->whereNull('meeting_id')->where('resolved_at', '<=', $session->starts_at)
                ->update(['meeting_id' => $id]);
            $agreements = Topic::where('meeting_id', $id)->get()->map(function (Topic $topic) {
                $topic->votes = DB::table('committee_votes')->where('topic_id', $topic->id)->get();
                if ($topic->snapshot) {
                    $topic->snapshot = RiskQuery::committeeSummary($topic->snapshot);
                }

                return $topic;
            });
            $version = ($prior->version ?? 0) + 1;
            $minute = DB::table('committee_minutes')->insertGetId([
                'meeting_id' => $id, 'version' => $version,
                'attendees' => json_encode(array_map('intval', $data['attendees'])),
                'signers' => json_encode(array_map('intval', $data['signers'])),
                'agreements' => $agreements->toJson(JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'deliberations' => $data['deliberations'], 'created_at' => now(),
            ]);
            Audit::record('comite.acta', 'committee_minutes', $minute, ['meeting_id' => $id, 'version' => $version]);
        });

        return back();
    }

    public function minute(Request $request, int $id, string $operation): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole('oficial', 'comite'), 403);
        DB::transaction(function () use ($id, $user, $operation, $request) {
            $meeting = DB::table('committee_minutes')->where('id', $id)->value('meeting_id');
            abort_unless($meeting, 404);
            DB::table('committee_meetings')->lockForUpdate()->find($meeting);
            $minute = DB::table('committee_minutes')->where('meeting_id', $meeting)->orderByDesc('version')->first();
            abort_unless($minute->id === $id && (bool) $minute->official_at === ($operation === 'enmiendas'), 409);
            $signers = json_decode($minute->signers, true);
            $key = ['minute_id' => $id, 'user_id' => $user->id];
            $signature = DB::table('minute_signatures')->where($key);
            if ($operation === 'oficializar' || $operation === 'enmiendas') {
                abort_unless($user->hasRole('oficial'), 403);
                if ($operation === 'oficializar') {
                    $signed = DB::table('minute_signatures')->where('minute_id', $id)->whereNotNull('signed_at')->pluck('user_id')->all();
                    abort_if(array_diff($signers, $signed) !== [], 409);
                    DB::table('committee_minutes')->where('id', $id)->update(['official_at' => now()]);
                } else {
                    $data = $request->validate(['correction' => 'required|string|max:5000']);
                    DB::table('minute_amendments')->insert($key + $data + ['created_at' => now()]);
                }
            } else {
                abort_unless($user->hasRole('comite') && in_array($user->id, $signers, true), 403);
                if ($operation === 'revisar') {
                    abort_if($signature->exists(), 409);
                    DB::table('minute_signatures')->insert($key + ['reviewed_at' => now()]);
                } else {
                    abort_unless($signature->whereNull('signed_at')->update(['signed_at' => now()]) === 1, 409);
                }
            }
            Audit::record("comite.$operation", 'committee_minutes', $id);
        });

        return back();
    }

    public function substitution(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $emergency = $request->boolean('emergency');
        abort_unless($actor->hasRole($emergency ? 'comite' : 'oficial'), 403);
        $data = $request->validate([
            'emergency' => 'required|boolean', 'holder_id' => 'required|integer', 'delegate_id' => 'required|integer|different:holder_id',
            'permissions' => 'required|array|list|min:1', 'permissions.*' => ['distinct', Rule::in(self::RESOURCES)],
            'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at|after:now',
            'deadline' => [Rule::requiredIf($emergency), 'nullable', 'date', 'after:now', 'before:ends_at'],
        ]);
        DB::transaction(function () use ($data, $actor, $emergency) {
            $holder = User::role('oficial')->findOrFail($data['holder_id']);
            $delegate = User::lockForUpdate()->findOrFail($data['delegate_id']);
            abort_unless($holder->enabled() && RiskPolicy::eligibleDelegate($delegate), 403);
            abort_if(($actor->id === $holder->id) === $emergency, 403);
            $id = DB::table('substitutions')->insertGetId([
                'holder_id' => $holder->id, 'delegate_id' => $delegate->id, 'permissions' => json_encode($data['permissions']),
                'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'],
                'approved_at' => $emergency ? null : now(), 'created_at' => now(),
            ]);
            if ($emergency) {
                $details = implode(', ', $data['permissions'])." · {$data['starts_at']} – {$data['ends_at']}";
                $topic = Committee::propose('substitution', $id, "Suplencia de {$holder->name} por {$delegate->name}", $details);
                DB::table('substitutions')->where('id', $id)->update(['topic_id' => $topic->id]);
                Committee::open($topic, $data, DB::table('substitutions')->find($id));
            }
            Audit::record('suplencia.registrada', 'substitutions', $id, $data);
        });

        return back();
    }
}
