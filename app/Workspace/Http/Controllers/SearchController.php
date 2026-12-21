<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Workspace\Queries\SearchQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SearchController
{
    public function __invoke(Request $request, SearchQuery $query): Response
    {
        $term = $request->validate(['q' => 'required|string|min:2|max:100'])['q'];
        $results = $query->results($request->user(), $term);

        Audit::record('search.read', 'search', 'query', [
            'length' => mb_strlen($term),
            'matches' => $results->count(),
        ]);

        return Inertia::render('Workspace/Search', ['q' => $term, 'results' => $results]);
    }
}
