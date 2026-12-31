<?php

namespace App\Risk\Actions;

use App\Identity\Actions\Privilege;
use App\Models\User;
use App\Risk\Models\Topic;
use App\Risk\Policies\RiskPolicy;
use App\Risk\Queries\RiskQuery;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use App\Workspace\Actions\RecertifyAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Committee
{
    private static function beneficiary(Topic $topic): ?int
    {
        return match ($topic->origin_type) {
            'privilege' => DB::table('privilege_requests')->where('id', $topic->origin_id)->value('user_id'),
            'access_review' => DB::table('access_checks')->where('id', $topic->origin_id)->value('user_id'),
            default => null,
        };
    }

    public static function requestPrivilege(int $requestId, string $details): int
    {
        return self::propose('privilege', $requestId, "Cambio de privilegios #$requestId", $details)->id;
    }

    public static function propose(string $type, int $id, string $title, ?string $details = null): Topic
    {
        $item = Topic::create(['origin_type' => $type, 'origin_id' => $id, 'status' => 'agenda', 'title' => $title, 'details' => $details]);
        Audit::record('comite.propuesto', 'committee_topics', $item->id, ['origin_type' => $type, 'origin_id' => $id]);

        return $item;
    }

    /**
     * Se fijan los participantes y las condiciones antes de aceptar el primer voto.
     *
     * @param  array{deadline: string, meeting_id?: int|numeric-string|null, quorum?: int|numeric-string, majority?: int|numeric-string, ...}  $data
     */
    public static function open(Topic $topic, array $data, ?object $substitution = null): void
    {
        abort_unless($topic->status === 'agenda', 409);
        $voters = User::role('comite')->where('active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when(self::beneficiary($topic), fn ($q, $beneficiary) => $q->whereKeyNot($beneficiary))
            ->when($substitution, fn ($q) => $q->where('id', '!=', $substitution->holder_id))
            ->orderBy('id')->pluck('id')->all();
        $quorum = $substitution ? count($voters) : (int) $data['quorum'];
        if (! $voters || count($voters) < $quorum) {
            throw ValidationException::withMessages(['quorum' => 'El quórum supera el número de integrantes habilitados.']);
        }
        $pending = $substitution && in_array($substitution->delegate_id, $voters, true);
        $urgent = ! isset($data['meeting_id']);
        if (! $urgent) {
            self::editableMeeting((int) $data['meeting_id']);
        }
        $topic->update([
            'status' => $pending ? 'pendiente_criterio' : 'votacion',
            'electorate' => $voters, 'quorum' => $quorum, 'majority' => $substitution ? 100 : $data['majority'],
            'urgent' => $urgent, 'meeting_id' => $data['meeting_id'] ?? null, 'deadline' => $data['deadline'],
        ]);
        Audit::record('comite.abierto', 'committee_topics', $topic->id, ['status' => $topic->status, 'quorum' => $quorum, 'majority' => $topic->majority]);
        foreach ($voters as $id) {
            $message = $pending ? 'El candidato integra el comité. El cómputo de su voto requiere una decisión pendiente.' : "Votación #{$topic->id} hasta {$topic->deadline}.";
            Inbox::send($id, "voto.{$topic->id}", $message, "/comite#asunto-{$topic->id}");
        }
    }

    public static function editableMeeting(int $meeting): object
    {
        $session = DB::table('committee_meetings')->lockForUpdate()->find($meeting);
        abort_unless(is_object($session), 404);
        abort_if(DB::table('committee_minutes')->where('meeting_id', $meeting)->exists(), 409);

        return $session;
    }

    public static function vote(Topic $topic, User $actor, string $vote): void
    {
        abort_unless($topic->status === 'votacion' && $topic->deadline?->isFuture(), 409);
        abort_unless($actor->enabled() && $actor->id !== self::beneficiary($topic) && $actor->hasRole('comite') && in_array($actor->id, $topic->electorate ?? [], true), 403);
        $data = ['user_id' => $actor->id, 'topic_id' => $topic->id];
        abort_if(DB::table('committee_votes')->where($data)->exists(), 409);
        DB::table('committee_votes')->insert($data + ['vote' => $vote, 'created_at' => now()]);
        Audit::record('comite.voto', 'committee_topics', $topic->id, ['vote' => $vote]);
        self::resolve($topic);
    }

    /** La fila del asunto debe estar bloqueada en la transacción del voto o del vencimiento. */
    public static function resolve(Topic $topic): void
    {
        if ($topic->status !== 'votacion') {
            return;
        }
        $votes = DB::table('committee_votes')->where('topic_id', $topic->id)
            ->when(self::beneficiary($topic), fn ($q, $beneficiary) => $q->where('user_id', '!=', $beneficiary))->pluck('vote');
        if ($votes->count() < count($topic->electorate ?? []) && $topic->deadline?->isFuture()) {
            return;
        }
        $inFavor = $votes->filter(fn ($v) => $v === 'si')->count();
        $approved = $votes->count() >= $topic->quorum && $inFavor * 100 >= $topic->majority * $votes->count();
        $result = $approved ? 'aprobado' : 'rechazado';
        $id = $topic->origin_id;
        $riskId = null;
        if ($topic->origin_type === 'substitution' && $approved) {
            $terms = DB::table('substitutions')->where('id', $id)->firstOrFail();
            $accounts = User::whereKey([$terms->holder_id, $terms->delegate_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sub = DB::table('substitutions')->lockForUpdate()->where('id', $id)->firstOrFail();
            $holder = $accounts->get($sub->holder_id);
            $delegate = $accounts->get($sub->delegate_id);
            if ($sub->revoked_at || $sub->ends_at <= now()->toDateTimeString() || ! $holder?->enabled()
                || ! $holder->hasRole('oficial') || ! $delegate || ! RiskPolicy::eligibleDelegate($delegate)) {
                $result = 'no_activada';
                DB::table('substitutions')->where('id', $id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                Audit::record('suplencia.activacion.denied', 'substitutions', $id, ['topic' => $topic->id]);
            } elseif ($delegate->hasRole('comite')) {
                $topic->update(['status' => 'pendiente_criterio']);
                Audit::record('suplencia.criterio_pendiente', 'substitutions', $id, ['topic' => $topic->id]);

                return;
            } else {
                DB::table('substitutions')->where('id', $id)->update(['approved_at' => now()]);
                Audit::record('suplencia.activada', 'substitutions', $id, ['topic' => $topic->id]);
            }
        }
        if ($topic->origin_type === 'exception') {
            $decision = DB::table('risk_decisions')->lockForUpdate()->where('id', $id)->firstOrFail();
            $riskId = $decision->risk_id;
            $status = $approved ? ($decision->expires_on && $decision->expires_on < today()->toDateString() ? 'vencida' : 'vigente') : 'rechazada';
            DB::table('risk_decisions')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
            Audit::record('riesgo.excepcion', 'risk_decisions', $id, ['status' => $status, 'topic' => $topic->id]);
        } elseif ($topic->origin_type === 'risk') {
            $riskId = $id;
        }
        $topic->update(['status' => $result, 'resolved_at' => now(),
            'snapshot' => $riskId ? RiskQuery::snapshot($riskId) : null]);
        if ($topic->origin_type === 'privilege') {
            Privilege::committeeDecision($id, $topic->id, $approved);
        } elseif ($topic->origin_type === 'access_review') {
            RecertifyAccess::committeeDecision($id, $topic->id, $approved);
        }
        Audit::record('comite.resultado', 'committee_topics', $topic->id, ['status' => $topic->status, 'votes' => $votes->count(), 'yes' => $inFavor]);
    }

    public static function informOfficers(string $key, string $message, string $url): void
    {
        foreach (User::role('oficial')->where('active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->pluck('id') as $id) {
            Inbox::send($id, $key, $message, $url);
        }
    }
}
