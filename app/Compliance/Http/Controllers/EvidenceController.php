<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\AssignPendingOwner;
use App\Compliance\Actions\ConfigureEvidenceRules;
use App\Compliance\Actions\FollowEvidence;
use App\Compliance\Actions\ProcessEvidence;
use App\Compliance\Actions\ReviewEvidence;
use App\Compliance\Actions\SubmitEvidence;
use App\Compliance\Data\EvidenceEventData;
use App\Compliance\Data\EvidenceRuleData;
use App\Compliance\Data\EvidenceSubmissionData;
use App\Compliance\Data\ExtensionDecisionData;
use App\Compliance\Data\OwnerPositionData;
use App\Compliance\Data\ReviewData;
use App\Compliance\Data\ScheduleData;
use App\Compliance\Data\ScheduleReviewData;
use App\Compliance\Queries\EvidencePageQuery;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EvidenceController
{
    public function index(Request $request, EvidencePageQuery $query): Response
    {
        $actor = $request->user();
        $page = $query->forUser($actor);
        Audit::record('evidence.view', 'user', $actor->id);

        return Inertia::render('Compliance/Evidence', $page);
    }

    public function rules(Request $request, ConfigureEvidenceRules $rules): RedirectResponse
    {
        $rules->execute($request->user(), fn () => EvidenceRuleData::validateAndCreate($request->all()));

        return back();
    }

    public function schedule(Request $request): RedirectResponse
    {
        ProcessEvidence::schedule($request->user(), ScheduleData::validateAndCreate($request->all()));

        return back();
    }

    public function assignOwner(Request $request, int $id, AssignPendingOwner $assign): RedirectResponse
    {
        $assign->evidence($request->user(), $id, OwnerPositionData::validateAndCreate($request->all()));

        return back()->with('success', 'Cargo asignado a la solicitud.');
    }

    public function reviewSchedule(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->hasRole('oficial'), 403);
        ProcessEvidence::review($request->user(), $id, ScheduleReviewData::validateAndCreate($request->all()));

        return back();
    }

    public function follow(Request $request, int $id, FollowEvidence $follow): RedirectResponse
    {
        $follow->record(
            $request->user(),
            $id,
            fn (string $dueOn) => EvidenceEventData::validateAndCreate(['due_on' => $dueOn] + $request->all()),
        );

        return back();
    }

    public function extend(Request $request, int $id, FollowEvidence $follow): RedirectResponse
    {
        $follow->decideExtension(
            $request->user(),
            $id,
            fn () => ExtensionDecisionData::validateAndCreate($request->all()),
        );

        return back();
    }

    public function submit(Request $request, int $id, SubmitEvidence $submit): RedirectResponse
    {
        $submit->execute(
            $request->user(),
            $id,
            fn () => EvidenceSubmissionData::validateAndCreate($request->all()),
        );

        return back();
    }

    public function review(Request $request, int $id, ReviewEvidence $review): RedirectResponse
    {
        $review->execute($request->user(), $id, ReviewData::validateAndCreate($request->all()));

        return back();
    }
}
