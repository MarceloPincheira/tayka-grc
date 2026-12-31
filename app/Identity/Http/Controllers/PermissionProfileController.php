<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\PermissionProfiles;
use App\Identity\Data\PermissionProfileData;
use App\Identity\Policies\PrivilegePolicy;
use App\Support\Services\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class PermissionProfileController
{
    public function save(Request $request): RedirectResponse
    {
        return $this->change($request, fn () => PermissionProfiles::save($request->user(), PermissionProfileData::validateAndCreate($request->all())), 'Borrador guardado.');
    }

    public function publish(Request $request, int $id): RedirectResponse
    {
        return $this->change($request, function () use ($request, $id) {
            $request->validate(['revision' => 'required|integer|min:1']);
            PermissionProfiles::publish($request->user(), $id, $request->integer('revision'));
        }, 'Versión publicada. Las asignaciones previas conservan su versión.');
    }

    public function retire(Request $request, int $id): RedirectResponse
    {
        return $this->change($request, fn () => PermissionProfiles::retire($request->user(), $id), 'Perfil retirado. Revisa las asignaciones activas o programadas.');
    }

    private function change(Request $request, callable $change, string $success): RedirectResponse
    {
        try {
            PrivilegePolicy::authorize($request->user());
            $change();
        } catch (AuthorizationException|ValidationException $exception) {
            Audit::record('profile.denied', 'user', $request->user()->id);
            throw $exception;
        }

        return back()->with('success', $success);
    }
}
