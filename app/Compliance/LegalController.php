<?php

namespace App\Compliance;

use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LegalController
{
    public function save(Request $request, ?int $id = null): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->allows('manage', 'control'), 403);
        $data = $request->validate([
            'decision_id' => 'required|integer|exists:control_decisions,id', 'regulation' => 'required|string|max:255',
            'article' => 'required|string|max:255', 'duty' => 'required|string|max:4000',
            'owner_id' => 'required|integer|exists:users,id,active,true',
            'valid_from' => 'required|date_format:Y-m-d', 'valid_until' => 'required|date_format:Y-m-d|after_or_equal:valid_from',
            'version_id' => 'nullable|integer', 'status' => 'required|in:pending,compliant,partial,non_compliant',
        ]);
        DB::transaction(function () use ($id, $data, $user) {
            Participants::require($data['owner_id']);
            $decision = Coverage::decisions()->where('d.id', $data['decision_id'])->firstOrFail();
            if ($decision->period_until < $data['valid_from'] || $decision->period_from > $data['valid_until']) {
                throw ValidationException::withMessages(['valid_from' => 'La vigencia debe coincidir al menos en parte con el período del alcance.']);
            }
            if (isset($data['version_id'])) {
                Coverage::requireSupport($user, $decision->id, (int) $data['version_id']);
            }
            $values = $data + ['author_id' => $user->id, 'updated_at' => now(), 'version_id' => null];
            $before = null;
            if ($id) {
                $query = DB::table('legal_obligations')->where('id', $id)->lockForUpdate();
                $before = $query->firstOrFail();
                $query->update($values);
            } else {
                $id = DB::table('legal_obligations')->insertGetId($values + ['created_at' => now()]);
            }
            Audit::record('legal.save', 'legal_obligation', $id, ['before' => $before, 'after' => $data]);
        });

        return back()->with('success', 'Obligación registrada.');
    }
}
