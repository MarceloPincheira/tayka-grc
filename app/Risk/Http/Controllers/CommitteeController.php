<?php

namespace App\Risk\Http\Controllers;

use App\Risk\Actions\ManageAgenda;
use App\Risk\Actions\ManageMinutes;
use App\Risk\Actions\ManageSubstitution;
use App\Risk\Data\CommitteeProposalData;
use App\Risk\Data\CommitteeRuleData;
use App\Risk\Data\MeetingMinutesData;
use App\Risk\Data\SubstitutionData;
use App\Risk\Queries\CommitteeQuery;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CommitteeController
{
    public function index(Request $request, CommitteeQuery $query): Response
    {
        $actor = $request->user();
        abort_unless($actor->hasAnyRole('oficial', 'comite'), 403);

        $agenda = $query->agenda($actor);
        Audit::record('comite.consulta', 'committee_topics', 'agenda');

        return Inertia::render('Risk/Committee', $agenda);
    }

    public function rules(Request $request, ManageAgenda $agenda): RedirectResponse
    {
        abort_unless($request->user()->hasRole('comite'), 403);
        $agenda->rules(CommitteeRuleData::validateAndCreate($request->all()));

        return back();
    }

    public function propose(Request $request, ManageAgenda $agenda): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        $agenda->propose(CommitteeProposalData::validateAndCreate($request->all()));

        return back();
    }

    public function topic(Request $request, ManageAgenda $agenda, int $id, string $operation): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasAnyRole('oficial', 'comite'), 403);
        $agenda->update($actor, $id, $operation, $request->only(
            'title', 'meeting_id', 'vote', 'quorum', 'majority', 'deadline',
        ));

        return back();
    }

    public function meeting(Request $request, ManageAgenda $agenda): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'starts_at' => 'required|date',
        ]);
        $agenda->schedule($data['name'], $data['starts_at']);

        return back();
    }

    public function minutes(Request $request, ManageMinutes $minutes, int $id): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        $minutes->draft($id, MeetingMinutesData::validateAndCreate($request->all()));

        return back();
    }

    public function minute(Request $request, ManageMinutes $minutes, int $id, string $operation): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasAnyRole('oficial', 'comite'), 403);
        $minutes->process($actor, $id, $operation, $request->input('correction'));

        return back();
    }

    public function substitution(Request $request, ManageSubstitution $action): RedirectResponse
    {
        $actor = $request->user();
        $role = $request->boolean('emergency') ? 'comite' : 'oficial';
        abort_unless($actor->hasRole($role), 403);
        $action->register($actor, SubstitutionData::validateAndCreate($request->all()));

        return back();
    }

    public function revoke(Request $request, ManageSubstitution $action, int $id): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('oficial'), 403);
        $action->revoke($actor, $id);

        return back();
    }
}
