<?php

namespace App\Identity;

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
            'catalogs' => [], 'assignments' => [], 'raci' => [], 'resources' => [], 'duties' => [], 'pending' => [], 'vacancies' => [], 'eligibleContacts' => [],
        ];
        if (! $functional) {
            return $data;
        }
        foreach (CatalogEntry::TYPES as $type) {
            $data['catalogs'][$type] = CatalogEntry::forType($type)->orderBy('name')->get(['id', 'name', 'description', 'revision']);
        }
        foreach (['assets', 'clients', 'suppliers', 'services'] as $table) {
            $fields = in_array($table, ['assets', 'services'], true) ? ['id', 'name', 'company_id'] : ['id', 'name'];
            $data['resources'][$table] = DB::table($table)->orderBy('name')->get($fields);
        }
        $data['assignments'] = DB::table('assignments')->latest('id')->get();
        $data['raci'] = DB::table('raci')->latest('id')->get();
        $data['duties'] = DB::table('duties')->latest('starts_at')->get();
        $data['eligibleContacts'] = Position::eligibleUsers()->pluck('id');
        $data['vacancies'] = PositionVacancies::get();
        $inactive = $users->where('active', false)->pluck('id');
        // Los registros anteriores requieren revisión aunque la cuenta todavía esté habilitada.
        $pending = DB::table('actions')->whereNotNull('owner_id')->where('progress', '<', 100)
            ->selectRaw("id,owner_id,name,due_on,'Acción' AS kind")
            ->unionAll(DB::table('evidence_requests')->whereNotNull('owner_id')->where('status', '<>', 'approved')
                ->selectRaw("id,owner_id,title,due_on,'Evidencia' AS kind"))
            ->unionAll(DB::table('evidence_schedules')->whereNotNull('owner_id')->whereNotNull('next_start')
                ->selectRaw("id,owner_id,title,next_start,'Solicitud periódica' AS kind"))
            ->unionAll(DB::table('risks')->whereNotNull('owner_id')
                ->selectRaw("id,owner_id,name,NULL,'Riesgo' AS kind"))
            ->unionAll(DB::table('control_assessments')->whereNotNull('owner_id')
                ->whereIn('decision_id', DB::table('control_decisions as d')->join('control_scopes as s', 's.id', 'd.scope_id')
                    ->whereNull('d.owner_position_id')->where('s.period_until', '>=', today())->select('d.id'))
                ->whereIn('id', DB::table('control_assessments')->selectRaw('max(id)')->groupBy('decision_id'))
                ->selectRaw("id,owner_id,measure,NULL,'Control' AS kind"))
            ->unionAll(DB::table('legal_obligations')->whereNotNull('owner_id')->where('valid_until', '>=', today())
                ->selectRaw("id,owner_id,regulation,valid_until,'Obligación legal' AS kind"))
            ->unionAll(DB::table('control_decisions')->whereNotNull('owner_id')
                ->whereIn('scope_id', DB::table('control_scopes')->where('period_until', '>=', today())->select('id'))
                ->whereNotExists(DB::table('control_assessments as a')->whereColumn('a.decision_id', 'control_decisions.id')->whereNotNull('a.owner_position_id'))
                ->selectRaw("id,owner_id,justification,review_on,'Aplicabilidad' AS kind"))
            ->unionAll(DB::table('contracts')->whereNotNull('owner_id')
                ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', today()))
                ->selectRaw("id,owner_id,service,ends_on,'Contrato' AS kind"))
            ->unionAll(DB::table('diligence_answers as a')->join('diligence_questionnaires as q', 'q.id', 'a.questionnaire_id')
                ->whereNotNull('a.owner_id')->whereNull('q.reviewed_at')->whereNull('a.answered_at')
                ->selectRaw("a.id,a.owner_id,concat(q.title, ' · ', a.code),a.due_on,'Pregunta' AS kind"))
            ->unionAll(DB::table('diligence_library as l')->join('diligence_answers as a', 'a.id', 'l.answer_id')
                ->whereNotNull('l.owner_id')->whereNull('l.invalidated_at')
                ->selectRaw("l.id,l.owner_id,a.code,NULL,'Biblioteca' AS kind"))
            ->unionAll(DB::table('diligence_packages')->whereIn('sender_id', $inactive)->whereNull('sent_at')
                ->selectRaw("id,sender_id,recipient,NULL,'Entrega pendiente' AS kind"));
        foreach (['assets' => 'Activo', 'services' => 'Servicio', 'processes' => 'Proceso'] as $table => $label) {
            $pending->unionAll(DB::table($table)->whereNotNull('owner_id')->selectRaw('id,owner_id,name,NULL,? AS kind', [$label]));
        }
        $pending->unionAll(DB::table('assets')->whereNotNull('custodian_id')->selectRaw("id,custodian_id,name,NULL,'Custodia' AS kind"));
        foreach (['primary_id' => 'Titular', 'substitute_id' => 'Suplente', 'escalation_id' => 'Escalamiento'] as $field => $label) {
            $pending->unionAll(DB::table('duties as d')->join('services as s', 's.id', 'd.service_id')
                ->whereIn('d.'.$field, $inactive)->where('d.ends_at', '>', now())
                ->selectRaw("d.id,d.$field,s.name,d.starts_at::date,? AS kind", ['Guardia · '.$label]));
        }
        $pending->unionAll(DB::table('raci')->whereNull('ends_at')->whereNotNull('responsible_id')
            ->selectRaw("id,NULL,activity,NULL,'RACI' AS kind"));
        $data['pending'] = $pending->orderBy('due_on')->orderBy('kind')->orderBy('id')->get()
            ->each(function ($row) {
                if (! str_starts_with($row->kind, 'Guardia') && $row->kind !== 'Entrega pendiente') {
                    $row->owner_id = null;
                }
            });

        return $data;
    }
}
