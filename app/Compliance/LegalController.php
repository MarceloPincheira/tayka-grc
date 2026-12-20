<?php

namespace App\Compliance;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class LegalController
{
    public function save(Request $request, SaveObligation $save, ?int $id = null): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->allows('manage', 'control'), 403);
        $save->execute($user, LegalData::validateAndCreate($request->all()), $id);

        return back()->with('success', 'Obligación registrada.');
    }
}
