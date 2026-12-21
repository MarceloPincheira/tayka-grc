<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\UpdateProfile;
use App\Identity\Data\ProfileNameData;
use App\Identity\Data\ProfilePasswordData;
use App\Identity\Data\ProfileThemeData;
use App\Identity\Policies\ProfilePolicy;
use App\Identity\Queries\ProfileQuery;
use App\Mcp\Services\Connector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController
{
    public function show(Request $request, ProfileQuery $query): Response
    {
        return Inertia::render('Identity/Profile', $query->forUser($request->user()));
    }

    public function revokeConnection(Request $request, int $id): RedirectResponse
    {
        Connector::revoke(ProfilePolicy::actor($request), $id);

        return redirect('/perfil?tab=conexiones')->with('success', 'Acceso revocado.');
    }

    public function name(Request $request, UpdateProfile $action): RedirectResponse
    {
        $actor = ProfilePolicy::actor($request);
        $data = ProfileNameData::validateAndCreate($request->only('name'));
        $action->name($actor, $request->session()->get('identity.version', 0), $data);

        return redirect('/perfil')->with('success', 'Nombre visible actualizado.');
    }

    public function theme(Request $request, UpdateProfile $action): JsonResponse
    {
        $actor = ProfilePolicy::actor($request);
        // Una pestaña antigua puede enviar las cookies de una sesión distinta.
        if ($request->hasHeader('X-Theme-Context')) {
            $context = $request->session()->get('identity.theme_context');
            abort_unless($request->header('X-Theme-Context') === $context, 409);
        }
        $data = ProfileThemeData::validateAndCreate($request->only('theme'));
        $action->theme($actor, $request->session()->get('identity.version', 0), $data);

        return response()->json(['theme' => $data->theme]);
    }

    public function password(Request $request, UpdateProfile $action): RedirectResponse
    {
        $actor = ProfilePolicy::actor($request);
        $credentials = $request->only('current_password', 'password', 'password_confirmation');
        $data = ProfilePasswordData::validateAndCreate($credentials);
        $version = $action->password($actor, $request->session()->get('identity.version', 0), $data);
        $request->session()->regenerate(true);
        $request->session()->put('identity.version', $version);

        return redirect('/perfil')->with('success', 'Contraseña actualizada. Se cerraron las demás sesiones.');
    }
}
