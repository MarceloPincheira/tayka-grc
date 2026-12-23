<?php

namespace App\Workspace\Http\Controllers;

use App\Diligence\Services\QuestionnaireAssistant;
use App\Workspace\Actions\CorrectiveWork;
use App\Workspace\Actions\OperationalReview;
use App\Workspace\Actions\RecertifyAccess;
use App\Workspace\Data\OperationData;
use App\Workspace\Queries\OperationsQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class OperationsController
{
    public function index(Request $request, OperationsQuery $query): RedirectResponse
    {
        $origin = $request->query('origin');
        if (is_string($origin) && preg_match('/^[a-z_]+:[1-9][0-9]*(?::[1-9][0-9]*)?$/D', $origin)) {
            $impact = $query->impact($request->user(), $origin);
            $url = $impact['nodes'][$origin]['url'];

            return redirect($url.(str_contains($url, '?') ? '&' : '?').'panel=impacto');
        }

        return redirect(match ($request->query('tab')) {
            'correcciones' => '/acciones',
            'revisiones' => '/accesos?panel=campanas',
            'lecciones' => '/incidentes',
            'asistencia' => '/terceros',
            default => '/inventario',
        });
    }

    public function context(Request $request, OperationsQuery $query, string $kind, int $id): JsonResponse
    {
        $source = $request->query('source', '');
        abort_unless(is_string($source), 404);

        return response()->json($query->context($request->user(), $kind, $id, $source), 200, ['Cache-Control' => 'private, no-store']);
    }

    public function record(Request $request, CorrectiveWork $work, OperationalReview $review, string $operation, int $id): JsonResponse
    {
        $actor = $request->user();
        $data = OperationData::fromOperation($operation, $request->all());
        if ($operation === 'corregir') {
            return response()->json(['id' => $work->create($actor, $id, $data->fields)]);
        }
        $correction = ['causa' => 'cause', 'ejecutar' => 'executed', 'verificar' => 'verify'];
        $types = ['proveedor' => 'supplier', 'compensar' => 'exception', 'escalar' => 'escalation', 'leccion' => 'lesson'];
        if (isset($correction[$operation])) {
            $work->record($actor, $id, $correction[$operation], $data->fields);
        } else {
            $review->register($actor, $types[$operation], $id, $data->fields);
        }

        return response()->json(['saved' => true]);
    }

    public function start(Request $request, RecertifyAccess $access): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'next' => 'required|date_format:Y-m-d|after:today']);

        return response()->json(['id' => $access->start($request->user(), $data['name'], $data['next'])]);
    }

    public function decide(Request $request, RecertifyAccess $access, int $campaign, int $grant): JsonResponse
    {
        $data = $request->validate(['decision' => 'required|in:keep,revoke,change', 'reason' => 'required|string|max:1000']);
        $access->review($request->user(), $campaign, $grant, $data['decision'], $data['reason']);

        return response()->json(['saved' => true]);
    }

    public function verify(Request $request, RecertifyAccess $access, int $campaign, int $grant): JsonResponse
    {
        $data = $request->validate(['replacement' => 'nullable|integer|min:1']);
        $access->review($request->user(), $campaign, $grant, null, null,
            isset($data['replacement']) ? (int) $data['replacement'] : null);

        return response()->json(['saved' => true]);
    }

    public function proposal(Request $request, QuestionnaireAssistant $assistant, int $id): JsonResponse
    {
        $data = $request->validate(['text' => 'present|nullable|string|max:5000']);
        $assistant->edit($request->user(), $id, $data['text']);

        return response()->json(['saved' => true]);
    }
}
