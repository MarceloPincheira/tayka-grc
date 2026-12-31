<?php

namespace App\Identity\Http\Controllers;

use App\Identity\Actions\ManageGroupLogo;
use App\Identity\Data\GroupLogoData;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Queries\OrganizationQuery;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use UnexpectedValueException;

final class GroupLogoController
{
    public function __construct(private AccessPolicy $policy) {}

    public function show(Request $request, OrganizationQuery $query): Response
    {
        $logo = $query->logo($request->user());
        abort_unless($request->query('v', (string) $logo->revision) === (string) $logo->revision, 404);
        try {
            $png = $logo->png();
        } catch (DecryptException|UnexpectedValueException) {
            abort(409, 'No se pudo leer el logo de la organización.');
        }

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, ManageGroupLogo $action): RedirectResponse
    {
        $actor = $this->officer($request);
        $data = GroupLogoData::validateAndCreate($request->all());
        $action->save($actor, $request->session()->get('identity.version', 0), $data);

        return back()->with('success', 'Logo de la organización guardado.');
    }

    public function destroy(Request $request, ManageGroupLogo $action): RedirectResponse
    {
        $actor = $this->officer($request);
        $data = $request->validate(GroupLogoData::revisionRules());
        $action->remove($actor, $request->session()->get('identity.version', 0), (int) $data['revision']);

        return back()->with('success', 'Logo de la organización retirado.');
    }

    private function officer(Request $request): User
    {
        $actor = $request->user();
        abort_unless($this->policy->manageGroupLogo($actor), 403);

        return $actor;
    }
}
