<?php

namespace App\Identity;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController
{
    public function show(Request $request): Response
    {
        return Inertia::render('Identity/Profile', ['profile' => $request->user()->only('name', 'email')]);
    }

    public function name(Request $request, UpdateProfile $action): RedirectResponse
    {
        $actor = ProfilePolicy::actor($request);
        $data = ProfileNameData::validateAndCreate($request->only('name'));
        $action->name($actor, $request->session()->get('identity.version', 0), $data);

        return redirect('/perfil')->with('success', 'Nombre visible actualizado.');
    }

    public function password(Request $request, UpdateProfile $action): RedirectResponse
    {
        $actor = ProfilePolicy::actor($request);
        $data = ProfilePasswordData::validateAndCreate($request->only('current_password', 'password', 'password_confirmation'));
        $version = $action->password($actor, $request->session()->get('identity.version', 0), $data);
        $request->session()->regenerate(true);
        $request->session()->put('identity.version', $version);

        return redirect('/perfil')->with('success', 'Contraseña actualizada. Se cerraron las demás sesiones.');
    }
}
