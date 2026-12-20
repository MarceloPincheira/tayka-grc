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
            'people' => DB::table('people')->orderBy('name')->get(),
            'companies' => DB::table('companies')->orderBy('name')->get(),
            'employments' => DB::table('employments')->latest('id')->get(),
            'users' => $users, 'functional' => $functional, 'bootstrap' => $actor->hasRole('arranque'),
            'catalogs' => [], 'assignments' => [], 'raci' => [], 'resources' => [], 'duties' => [], 'pending' => [],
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
        $inactive = $users->where('active', false)->pluck('id');
        if ($inactive->isEmpty()) {
            return $data;
        }
        $data['pending'] = DB::table('actions')->whereIn('owner_id', $inactive)->where('progress', '<', 100)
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
            ->orderBy('due_on')->get();

        return $data;
    }
}
