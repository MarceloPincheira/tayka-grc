<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Workspace\Data\SearchData;
use App\Workspace\Queries\SearchQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SearchController
{
    public function __invoke(Request $request, SearchQuery $query): Response
    {
        $filters = SearchData::validateAndCreate($request->only('q', 'type', 'company', 'page'));
        $results = $query->results($request->user(), $filters);

        Audit::record('search.read', 'search', 'query', [
            'length' => mb_strlen($filters->q),
            'matches' => $results['pagination']['total'],
            'page' => $filters->page,
        ]);

        return Inertia::render('Workspace/Search', ['q' => $filters->q, ...$results]);
    }

    public function suggestions(Request $request, SearchQuery $query): JsonResponse
    {
        $filters = SearchData::validateAndCreate(['q' => $request->post('q')]);
        $results = $query->suggestions($request->user(), $filters);

        Audit::record('search.suggested', 'search', 'query', [
            'length' => mb_strlen($filters->q),
            'matches' => count($results),
        ]);

        return response()->json(['results' => $results], headers: ['Cache-Control' => 'private, no-store']);
    }
}
