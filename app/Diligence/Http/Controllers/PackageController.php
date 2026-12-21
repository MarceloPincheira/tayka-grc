<?php

namespace App\Diligence\Http\Controllers;

use App\Diligence\Actions\DeliverPackage;
use App\Diligence\Actions\GeneratePackage;
use App\Diligence\Data\DeliveryData;
use App\Diligence\Data\DeliveryProfileData;
use App\Diligence\Data\GeneratePackageData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

final class PackageController
{
    public function profile(Request $request, int $id, GeneratePackage $action): RedirectResponse
    {
        $profileId = $action->createProfile(
            $request->user(),
            $id,
            fn () => DeliveryProfileData::validateAndCreate($request->all()),
        );
        Inertia::flash('created_delivery_profile_id', $profileId);

        return back();
    }

    public function generate(Request $request, int $id, GeneratePackage $action): RedirectResponse
    {
        $action->generate(
            $request->user(),
            $id,
            fn () => GeneratePackageData::validateAndCreate($request->all()),
        );

        return back();
    }

    public function download(Request $request, int $id, DeliverPackage $action): Response
    {
        $bytes = $action->download($request->user(), $id);

        return response($bytes, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => "attachment; filename=entrega-$id.zip",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function confirm(Request $request, int $id, DeliverPackage $action): RedirectResponse
    {
        $action->confirm(
            $request->user(),
            $id,
            fn () => DeliveryData::validateAndCreate($request->all()),
        );

        return back();
    }
}
