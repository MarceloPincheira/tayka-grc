<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\Privilege;
use App\Identity\Data\PrivilegeData;
use App\Identity\Policies\PrivilegePolicy;
use App\Identity\Queries\PrivilegeQuery;
use App\Support\Services\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

    public function preview(Request $request): JsonResponse
    {
        try {
            PrivilegePolicy::authorize($request->user());
            $data = PrivilegeData::validateAndCreate(['reason' => 'Vista previa'] + $request->all());

            return response()->json(Privilege::preview($request->user(), $data));
        } catch (AuthorizationException|ValidationException $exception) {
            Audit::record('privilege.denied', 'user', $request->user()->id);
            throw $exception;
        }
    }

    public function request(Request $request): RedirectResponse
    {
        try {
            PrivilegePolicy::authorize($request->user(), true);
            Privilege::request($request->user(), PrivilegeData::validateAndCreate($request->all()));
        } catch (AuthorizationException|ValidationException $exception) {
            Audit::record('privilege.denied', 'user', $request->user()->id);
            throw $exception;
        }

        return back()->with('success', 'Solicitud registrada. Espera la decisión correspondiente.');
    }

    public function decide(Request $request, int $id, string $decision): RedirectResponse
    {
        try {
            PrivilegePolicy::authorize($request->user(), true);
            $request->validate(['user_id' => 'missing', 'profile_version_id' => 'missing', 'permission_code' => 'missing',
                'resource' => 'missing', 'action' => 'missing', 'scope_kind' => 'missing', 'scope_type' => 'missing',
                'company_id' => 'missing', 'resource_id' => 'missing', 'starts_at' => 'missing', 'ends_at' => 'missing']);
            $rule = in_array($decision, ['verificar', 'revocar'], true) ? 'required' : 'nullable';
            $data = $request->validate(['reason' => $rule.'|string|min:5|max:1000']);
            Privilege::decide($request->user(), $id, $decision, $data['reason'] ?? null);
        } catch (AuthorizationException|ValidationException $exception) {
            Audit::record('privilege.denied', 'privilege_request', $id, ['decision' => $decision]);
            throw $exception;
        }

        return back()->with('success', 'Decisión registrada.');
    }
}
