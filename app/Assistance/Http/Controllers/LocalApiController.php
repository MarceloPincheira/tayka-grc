<?php

namespace App\Assistance\Http\Controllers;

use App\Assistance\Actions\AuthorizeLocal;
use App\Assistance\Actions\CallTool;
use App\Assistance\Data\DeviceData;
use App\Mcp\Services\Connector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LocalApiController
{
    public function discover(): JsonResponse
    {
        return response()->json(['protocol' => 'tayka-local-v1', 'destination' => Connector::issuer()]);
    }

    public function start(Request $request, AuthorizeLocal $local): JsonResponse
    {
        abort_unless(array_keys($request->all()) === ['client'], 403);
        $data = DeviceData::validateAndCreate($request->all());
        abort_if($data->client === null || $data->client === '', 422);

        return response()->json($local->start($data->client), 201, ['Cache-Control' => 'no-store']);
    }

    public function token(Request $request, AuthorizeLocal $local): JsonResponse
    {
        abort_unless(array_keys($request->all()) === ['secret'], 403);
        $data = DeviceData::validateAndCreate($request->all());
        abort_if($data->secret === null || $data->secret === '', 422);
        $grant = $local->exchange($data->secret);

        return response()->json($grant, $grant ? 200 : 202, ['Cache-Control' => 'no-store']);
    }

    public function tools(Request $request, CallTool $call): JsonResponse
    {
        return response()->json($call->execute($request->bearerToken(), $request->all()), 200, ['Cache-Control' => 'no-store']);
    }
}
