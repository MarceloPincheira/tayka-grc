<?php

namespace App\Workspace\Http\Controllers;

use App\Workspace\Actions\PersonalSpace;
use App\Workspace\Actions\ReassignAssets;
use App\Workspace\Data\AssetDraftData;
use App\Workspace\Data\ReassignmentBatchData;
use App\Workspace\Data\SavedViewData;
use App\Workspace\Queries\RecordHistoryQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PersonalSpaceController
{
    public function __construct(private PersonalSpace $space) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->space->read($request->user()))->header('Cache-Control', 'private, no-store');
    }

    public function record(Request $request): JsonResponse
    {
        $data = $request->validate(['ref' => 'required|string|max:70|regex:/^[a-z_]+:[0-9]{1,18}:[0-9]{1,18}$/', 'favorite' => 'sometimes|boolean']);
        $this->space->visit($request->user(), $data['ref'], $data['favorite'] ?? null);

        return $this->index($request);
    }

    public function saveView(Request $request): JsonResponse
    {
        $this->space->save($request->user(), SavedViewData::validateAndCreate($request->all()));

        return $this->index($request);
    }

    public function removeView(Request $request, int $id): JsonResponse
    {
        $this->space->remove($request->user(), $id);

        return $this->index($request);
    }

    public function draft(Request $request, int $id): JsonResponse
    {
        $draft = $request->isMethod('post') ? AssetDraftData::validateAndCreate($request->all()) : null;

        return response()->json($this->space->draft($request->user(), $id, $request->isMethod('delete'), $draft))->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, ReassignAssets $action): JsonResponse
    {
        return response()->json($action->preview($request->user(), ReassignmentBatchData::validateAndCreate($request->all())));
    }

    public function confirm(Request $request, ReassignAssets $action): JsonResponse
    {
        $data = $request->validate(['token' => 'required|uuid']);

        return response()->json($action->confirm($request->user(), $data['token']));
    }

    public function history(Request $request, RecordHistoryQuery $query, string $source, int $id, int $company): JsonResponse
    {
        return response()->json($query->read($request->user(), $source, $id, $company))->header('Cache-Control', 'private, no-store');
    }
}
