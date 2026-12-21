<?php

namespace Database\Seeders\Review;

use App\Risk\Models\Topic;
use App\Risk\Queries\RiskQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class RiskCommittee
{
    public function record(ReviewContext $c): int
    {
        $start = CarbonImmutable::today()->subDays(28)->setTime(14, 0);
        $meeting = DB::table('committee_meetings')->insertGetId([
            'name' => '[Ejemplo] Comité de accesos al portal', 'starts_at' => $start,
            'created_at' => $start->subWeek(), 'updated_at' => $start,
        ]);
        $conditions = 'Mantener dos perfiles temporales de aprobación hasta completar el relevo.';
        $limits = 'Solo en el portal de operaciones de la sociedad norte, sin acceso a la configuración.';
        $compensation = 'Un segundo responsable comprueba a diario las aprobaciones de ambos perfiles.';
        $decision = DB::table('risk_decisions')->insertGetId([
            'risk_id' => $c->risk, 'user_id' => $c->author, 'kind' => 'excepcion', 'status' => 'vencida',
            'conditions' => $conditions, 'limits' => $limits, 'compensation' => $compensation,
            'review_on' => $start->addWeek(), 'expires_on' => $start->addWeeks(2),
            'created_at' => $start->subDays(3), 'updated_at' => $start->addDays(15),
        ]);
        $voters = [$c->author, $c->reviewer, $c->staff];
        $this->vote($meeting, $voters, $start->subDay(), [
            'origin_type' => 'control', 'origin_id' => $c->controls[0], 'urgent' => true,
            'title' => '[Ejemplo] Espaciar las revisiones de privilegios',
            'details' => 'Se propone pasar de una revisión trimestral a una semestral.', 'status' => 'rechazado',
        ], ['no', 'no', 'si']);
        $topic = $this->vote($meeting, $voters, $start, [
            'origin_type' => 'exception', 'origin_id' => $decision,
            'title' => '[Ejemplo] Autorizar dos perfiles temporales por catorce días',
            'details' => implode("\n", [$conditions, $limits, $compensation]), 'status' => 'aprobado',
            'snapshot' => json_encode(RiskQuery::snapshot($c->risk), JSON_THROW_ON_ERROR),
        ], ['si', 'si', 'abstencion']);
        DB::table('risk_decisions')->where('id', $decision)->update(['topic_id' => $topic]);
        $this->minutes($c, $meeting, $voters, $start);

        return $topic;
    }

    /**
     * @param  list<int>  $voters
     * @param  array{origin_type:string, origin_id:int, title:string, details:string, status:string, urgent?:bool, snapshot?:string}  $topic
     * @param  list<'si'|'no'|'abstencion'>  $votes
     */
    private function vote(int $meeting, array $voters, CarbonImmutable $start, array $topic, array $votes): int
    {
        $id = DB::table('committee_topics')->insertGetId($topic + [
            'meeting_id' => $meeting, 'electorate' => json_encode($voters, JSON_THROW_ON_ERROR),
            'quorum' => 2, 'majority' => 60, 'deadline' => $start->addHour(), 'resolved_at' => $start->addMinutes(30),
            'created_at' => $start->subDays(2), 'updated_at' => $start->addMinutes(30),
        ]);
        foreach ($voters as $index => $user) {
            DB::table('committee_votes')->insert([
                'topic_id' => $id, 'user_id' => $user, 'vote' => $votes[$index],
                'created_at' => $start->addMinutes(20 + 5 * $index),
            ]);
        }

        return $id;
    }

    /** @param list<int> $voters */
    private function minutes(ReviewContext $c, int $meeting, array $voters, CarbonImmutable $start): void
    {
        $agreements = Topic::where('meeting_id', $meeting)->orderBy('id')->get()->each(function (Topic $topic) {
            $topic->votes = DB::table('committee_votes')->where('topic_id', $topic->id)->orderBy('created_at')->get();
            if ($topic->snapshot) {
                $topic->snapshot = RiskQuery::committeeSummary($topic->snapshot);
            }
        });
        $signers = [$c->reviewer, $c->staff];
        $minute = DB::table('committee_minutes')->insertGetId([
            'meeting_id' => $meeting, 'version' => 1, 'attendees' => json_encode($voters, JSON_THROW_ON_ERROR),
            'signers' => json_encode($signers, JSON_THROW_ON_ERROR), 'agreements' => $agreements->toJson(JSON_THROW_ON_ERROR),
            'deliberations' => 'Se mantiene la revisión trimestral por la frecuencia de traslados. El comité autorizó el relevo durante catorce días con doble control y pidió verificar los permisos al cierre.',
            'created_at' => $start->addHour(), 'updated_at' => $start->addDays(2), 'official_at' => $start->addDays(2),
        ]);
        foreach ($signers as $index => $user) {
            DB::table('minute_signatures')->insert([
                'minute_id' => $minute, 'user_id' => $user, 'reviewed_at' => $start->addHours(2 + $index),
                'signed_at' => $start->addHours(24 + $index),
            ]);
        }
        DB::table('minute_amendments')->insert([
            'minute_id' => $minute, 'user_id' => $c->author, 'created_at' => $start->addDays(3),
            'correction' => 'Se precisa que el plazo del relevo se cuenta en días corridos desde la votación.',
        ]);
    }

    public function schedule(ReviewContext $c): void
    {
        $meeting = DB::table('committee_meetings')->insertGetId([
            'name' => '[Ejemplo] Seguimiento de permisos', 'starts_at' => today()->addDays(10)->setTime(14, 0),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('committee_topics')->insert([
            'meeting_id' => $meeting, 'origin_type' => 'action', 'origin_id' => $c->action, 'status' => 'agenda',
            'title' => '[Ejemplo] Revisar el avance de la depuración de permisos',
            'details' => 'Comprobar los perfiles retirados y las revisiones pendientes antes del próximo compromiso externo.',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
