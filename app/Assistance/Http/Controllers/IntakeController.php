<?php

namespace App\Assistance\Http\Controllers;

use App\Assistance\Actions\ManageIntake;
use App\Assistance\Actions\ReceiveSources;
use App\Assistance\Data\CorrectionData;
use App\Assistance\Data\DateResolutionData;
use App\Assistance\Data\MappingData;
use App\Assistance\Data\SelectionData;
use App\Assistance\Data\UploadData;
use App\Assistance\Policies\IntakePolicy;
use App\Assistance\Queries\IntakeQuery;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class IntakeController
{
    public function show(Request $request, IntakeQuery $query, ?int $id = null): Response
    {
        return Inertia::render('Assistance/Import', $query->page($request->user(), $id));
    }

    public function upload(Request $request, ReceiveSources $receive): RedirectResponse
    {
        return redirect('/incorporacion/'.$receive->execute($request->user(), UploadData::validateAndCreate($request->all())));
    }

    public function download(Request $request, int $id): StreamedResponse
    {
        $source = IntakePolicy::source($request->user(), $id);
        $bytes = $source->bytes();
        Audit::record('intake.download', 'intake_source', $source->id);

        return response()->streamDownload(static function () use ($bytes) {
            echo $bytes;
        }, basename($source->path), ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function map(Request $request, ManageIntake $manage, int $id): RedirectResponse
    {
        $manage->map($request->user(), $id, MappingData::validateAndCreate($request->all()));

        return redirect('/incorporacion/'.$id);
    }

    public function resolve(Request $request, ManageIntake $manage, int $id): RedirectResponse
    {
        $manage->resolve($request->user(), $id, DateResolutionData::validateAndCreate($request->all()));

        return redirect('/incorporacion/'.$id);
    }

    public function correct(Request $request, ManageIntake $manage, int $id): RedirectResponse
    {
        $manage->correct($request->user(), $id, CorrectionData::validateAndCreate($request->all()));

        return redirect('/incorporacion/'.$id);
    }

    public function apply(Request $request, ManageIntake $manage, int $id): RedirectResponse
    {
        $manage->execute($request->user(), $id, SelectionData::validateAndCreate($request->all()), false);

        return redirect('/incorporacion/'.$id);
    }

    public function undo(Request $request, ManageIntake $manage, int $id): RedirectResponse
    {
        $manage->execute($request->user(), $id, SelectionData::validateAndCreate($request->all()), true);

        return redirect('/incorporacion/'.$id);
    }
}
