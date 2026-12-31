<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Workspace\Actions\SavedEvidenceSearches;
use App\Workspace\Data\SearchData;
use App\Workspace\Models\SavedEvidenceSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SavedEvidenceSearchController
{
    public function index(Request $request): JsonResponse
    {
        $searches = SavedEvidenceSearch::owned($request->user())->latest('id')
            ->get(['id', 'criteria', 'created_at'])
            ->map(fn (SavedEvidenceSearch $item) => $item->summary());
        Audit::record('evidence_search.listed', 'saved_evidence_search', 'list');

        return $this->response(['searches' => $searches]);
    }

    public function store(Request $request, SavedEvidenceSearches $action): JsonResponse
    {
        $criteria = SearchData::validateAndCreate($request->only('q', 'company'));

        return $this->response($action->save($request->user(), $criteria)->summary(), 201);
    }

    public function compare(Request $request, int $id, SavedEvidenceSearches $action): JsonResponse
    {
        return $this->response($action->compare($request->user(), $id));
    }

    public function destroy(Request $request, int $id, SavedEvidenceSearches $action): JsonResponse
    {
        $action->remove($request->user(), $id);

        return $this->response([]);
    }

    /** @param array<string,mixed> $data */
    private function response(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, ['Cache-Control' => 'private, no-store']);
    }
}
