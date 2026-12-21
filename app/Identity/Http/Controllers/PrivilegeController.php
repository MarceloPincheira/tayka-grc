<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\Privilege;
use App\Identity\Data\PrivilegeData;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class PrivilegeController
{
    public function index(Request $request, AccessPolicy $policy): Response
    {
        $actor = $request->user();
        $admin = $policy->administer($actor);
        Audit::record('privilege.consulted', 'user', $actor->id);

        return Inertia::render('Identity/Access', [
            'admin' => $admin,
            'actorId' => $actor->id,
            'bootstrap' => $actor->hasRole('arranque'),
            'approver' => $actor->hasAnyRole(['oficial', 'arranque']),
            'requests' => DB::table('privilege_requests')->when(! $admin, fn ($q) => $q->where('user_id', $actor->id))
                ->latest('id')->get(['id', 'user_id', 'action', 'resource', 'inventory_type', 'resource_id', 'company_id',
                    'starts_at', 'ends_at', 'status', 'reason', 'slack_url', 'committee_id', ...($admin ? ['requested_by', 'decided_by'] : [])]),
            'users' => User::with('roles')->when(! $admin, fn ($q) => $q->whereKey($actor->id))->orderBy('name')->get()
                ->map(fn (User $user) => [
                    ...$user->only('id', 'name', 'review_due_since'),
                    'active' => $user->enabled(),
                    'roles' => $user->getRoleNames(),
                ]),
            'companies' => DB::table('companies')->when(! $admin, fn ($q) => $q->whereIn('id',
                DB::table('privilege_requests')->where('user_id', $actor->id)->select('company_id')))->orderBy('name')->get(['id', 'name']),
            'resources' => AccessPolicy::RESOURCES,
            'actions' => array_combine(AccessPolicy::RESOURCES, array_map(AccessPolicy::actionsFor(...), AccessPolicy::RESOURCES)),
            'companyOnly' => AccessPolicy::COMPANY_ONLY,
            'inventoryTypes' => AccessPolicy::INVENTORY_TYPES,
            'roles' => AccessPolicy::ROLES,
        ]);
    }

    public function request(Request $request, AccessPolicy $policy): RedirectResponse
    {
        abort_unless($policy->administer($request->user()), 403);
        try {
            Privilege::request($request->user(), PrivilegeData::validateAndCreate($request->all()));
        } catch (AuthorizationException $exception) {
            Audit::record('privilege.denied', 'user', $request->user()->id);
            throw $exception;
        }

        return back()->with('success', 'Solicitud registrada. Espera la decisión correspondiente.');
    }

    public function decide(Request $request, int $id, string $decision): RedirectResponse
    {
        $rule = in_array($decision, ['verificar', 'revocar'], true) ? 'required' : 'nullable';
        $data = $request->validate(['reason' => $rule.'|string|min:5|max:1000']);
        try {
            Privilege::decide($request->user(), $id, $decision, $data['reason'] ?? null);
        } catch (AuthorizationException $exception) {
            Audit::record('privilege.denied', 'privilege_request', $id, ['decision' => $decision]);
            throw $exception;
        }

        return back()->with('success', 'Decisión registrada.');
    }
}
