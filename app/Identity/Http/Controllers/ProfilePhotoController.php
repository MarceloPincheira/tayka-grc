<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\ManageProfilePhoto;
use App\Identity\Data\ProfilePhotoData;
use App\Identity\Policies\ProfilePolicy;
use App\Identity\Queries\ProfileQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ProfilePhotoController
{
    public function show(Request $request, ProfileQuery $query): Response
    {
        $photo = $query->photo($request->user());
        abort_unless($request->query('v', $photo->version) === $photo->version, 404);
        $bytes = base64_decode($photo->jpeg, true);
        abort_if($bytes === false, 404);

        return response($bytes, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, ManageProfilePhoto $action): RedirectResponse
    {
        $actor = ProfilePolicy::actor($request);
        $data = ProfilePhotoData::validateAndCreate($request->only('photo'));
        $action->save($actor, $request->session()->get('identity.version', 0), $data);

        return redirect('/perfil')->with('success', 'Foto de perfil guardada.');
    }

    public function destroy(Request $request, ManageProfilePhoto $action): RedirectResponse
    {
        $action->remove(ProfilePolicy::actor($request), $request->session()->get('identity.version', 0));

        return redirect('/perfil')->with('success', 'Foto de perfil eliminada.');
    }
}
