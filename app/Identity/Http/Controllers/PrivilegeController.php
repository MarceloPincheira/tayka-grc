<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\Privilege;
use App\Identity\Data\PrivilegeData;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Queries\PrivilegeQuery;
use App\Support\Services\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PrivilegeController
{
    public function index(Request $request, PrivilegeQuery $query): Response
    {
        $actor = $request->user();
        Audit::record('privilege.consulted', 'user', $actor->id);

        return Inertia::render('Identity/Access', $query->forActor($actor));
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
