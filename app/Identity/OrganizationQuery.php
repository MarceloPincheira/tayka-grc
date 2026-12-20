<?php

namespace App\Identity;

use App\Compliance\Participants;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class OrganizationQuery
{
    public function data(User $actor): array
    {
        $resettable = app(AccessPolicy::class)->resettableUsers($actor)->pluck('id')->flip();
        $functional = $actor->hasRole('oficial');
        $users = User::with('roles')->orderBy('name')->get()->map(fn (User $user) => [
            ...$user->only(['id', 'name', 'person_id', 'email', 'review_due_since']),
            'active' => $user->enabled(),
            'can_reset' => $resettable->has($user->id),
            'can_terminate' => ! $actor->is($user) && (! $user->hasRole('oficial') || $functional),
            'roles' => $user->getRoleNames(),
            'confirmed' => $user->hasEnabledTwoFactorAuthentication(),
        ]);
        $data = [
            'people' => DB::table('people')->orderBy('name')->get(['id', 'name', 'contact', 'terminated_at']),
            'companies' => DB::table('companies')->orderBy('name')->get(['id', 'name', 'country']),
            'employments' => DB::table('employments')->latest('id')->get(),
            'users' => $users, 'functional' => $functional, 'bootstrap' => $actor->hasRole('arranque'),
            'catalogs' => [], 'assignments' => [], 'raci' => [], 'resources' => [], 'duties' => [], 'pending' => [], 'eligibleContacts' => [],
        ];
        if (! $functional) {
            return $data;
        }
        foreach (['areas', 'positions', 'functions'] as $table) {
            $data['catalogs'][$table] = DB::table($table)->orderBy('name')->get();
        }
        foreach (['assets', 'clients', 'suppliers', 'services'] as $table) {
            $fields = in_array($table, ['assets', 'services'], true) ? ['id', 'name', 'company_id'] : ['id', 'name'];
            $data['resources'][$table] = DB::table($table)->orderBy('name')->get($fields);
        }
        $data['assignments'] = DB::table('assignments')->latest('id')->get();
        $data['raci'] = DB::table('raci')->latest('id')->get();
        $data['duties'] = DB::table('duties')->latest('starts_at')->get();
        $data['eligibleContacts'] = Participants::eligible()->whereDoesntHave('roles', fn ($q) => $q->where('name', 'arranque'))->pluck('id');
        $inactive = $users->where('active', false)->pluck('id');
        if ($inactive->isEmpty() && $data['people']->whereNotNull('terminated_at')->isEmpty()) {
            return $data;
        }
        $pending = DB::table('actions')->whereIn('owner_id', $inactive)->where('progress', '<', 100)
            ->selectRaw("id,owner_id,name,due_on,'Acción' AS kind")
            ->unionAll(DB::table('evidence_requests')->whereIn('owner_id', $inactive)->where('status', '<>', 'approved')
                ->selectRaw("id,owner_id,title,due_on,'Evidencia' AS kind"))
            ->unionAll(DB::table('evidence_schedules')->whereIn('owner_id', $inactive)->whereNotNull('next_start')
                ->selectRaw("id,owner_id,title,next_start,'Solicitud periódica' AS kind"))
            ->unionAll(DB::table('risks')->whereIn('owner_id', $inactive)
                ->selectRaw("id,owner_id,name,NULL,'Riesgo' AS kind"))
            ->unionAll(DB::table('control_assessments')->whereIn('owner_id', $inactive)
                ->whereIn('id', DB::table('control_assessments')->selectRaw('max(id)')->groupBy('decision_id'))
                ->selectRaw("id,owner_id,measure,NULL,'Control' AS kind"))
            ->unionAll(DB::table('legal_obligations')->whereIn('owner_id', $inactive)->where('valid_until', '>=', today())
                ->selectRaw("id,owner_id,regulation,valid_until,'Obligación legal' AS kind"))
            ->unionAll(DB::table('control_decisions')->whereIn('owner_id', $inactive)
                ->selectRaw("id,owner_id,justification,review_on,'Aplicabilidad' AS kind"))
            ->unionAll(DB::table('contracts')->whereIn('owner_id', $inactive)
                ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', today()))
                ->selectRaw("id,owner_id,service,ends_on,'Contrato' AS kind"))
            ->unionAll(DB::table('diligence_answers as a')->join('diligence_questionnaires as q', 'q.id', 'a.questionnaire_id')
                ->whereIn('a.owner_id', $inactive)->whereNull('q.reviewed_at')->whereNull('a.answered_at')
                ->selectRaw("a.id,a.owner_id,concat(q.title, ' · ', a.code),a.due_on,'Pregunta' AS kind"))
            ->unionAll(DB::table('diligence_library as l')->join('diligence_answers as a', 'a.id', 'l.answer_id')
                ->whereIn('l.owner_id', $inactive)->whereNull('l.invalidated_at')
                ->selectRaw("l.id,l.owner_id,a.code,NULL,'Biblioteca' AS kind"))
            ->unionAll(DB::table('diligence_packages')->whereIn('sender_id', $inactive)->whereNull('sent_at')
                ->selectRaw("id,sender_id,recipient,NULL,'Entrega pendiente' AS kind"));
        foreach (['assets' => 'Activo', 'services' => 'Servicio', 'processes' => 'Proceso'] as $table => $label) {
            $pending->unionAll(DB::table($table)->whereIn('owner_id', $inactive)->selectRaw('id,owner_id,name,NULL,? AS kind', [$label]));
        }
        $pending->unionAll(DB::table('assets')->whereIn('custodian_id', $inactive)->selectRaw("id,custodian_id,name,NULL,'Custodia' AS kind"));
        foreach (['primary_id' => 'Titular', 'substitute_id' => 'Suplente', 'escalation_id' => 'Escalamiento'] as $field => $label) {
            $pending->unionAll(DB::table('duties as d')->join('services as s', 's.id', 'd.service_id')
                ->whereIn('d.'.$field, $inactive)->where('d.ends_at', '>', now())
                ->selectRaw("d.id,d.$field,s.name,d.starts_at::date,? AS kind", ['Guardia · '.$label]));
        }
        foreach (['responsible_id' => 'R', 'accountable_id' => 'A', 'consulted_id' => 'C', 'informed_id' => 'I'] as $field => $role) {
            $pending->unionAll(DB::table('raci as r')->join('people as p', 'p.id', 'r.'.$field)
                ->leftJoin('users as u', 'u.person_id', 'p.id')->whereNotNull('p.terminated_at')->whereNull('r.ends_at')
                ->selectRaw("r.id,u.id,concat(r.activity, ' · ', p.name),NULL,? AS kind", ['RACI · '.$role]));
        }
        $data['pending'] = $pending->orderBy('due_on')->orderBy('kind')->orderBy('id')->get();

        return $data;
    }
}
