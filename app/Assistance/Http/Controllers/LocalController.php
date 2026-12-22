<?php

namespace App\Assistance\Http\Controllers;

use App\Assistance\Actions\AuthorizeLocal;
use App\Assistance\Actions\ReviewProposals;
use App\Assistance\Data\FragmentData;
use App\Assistance\Data\LocalPermissionsData;
use App\Assistance\Data\ProposalData;
use App\Assistance\Queries\LocalQuery;
use App\Assistance\Services\ConnectorBundle;
use App\Assistance\Services\SharedContent;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class LocalController
{
    public function download(Request $request, ConnectorBundle $bundle, string $client): \Illuminate\Http\Response
    {
        $filename = $bundle->filename($client);
        $bytes = $bundle->create($client);
        Audit::record('local.download', 'user', $request->user()->id, compact('client'));

        return response($bytes, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename='.$filename,
        ]);
    }

    public function show(Request $request, LocalQuery $query): Response
    {
        $params = $request->validate(['code' => 'sometimes|string|size:32', 'connection' => 'sometimes|integer|min:1', 'id' => 'sometimes|integer|min:1', 'type' => 'sometimes|string|in:revision,decision,corte,source,answer,evidence,document,training']);

        return Inertia::render('Assistance/Local', $query->page($request->user(), $params));
    }

    public function configure(Request $request, AuthorizeLocal $local): RedirectResponse
    {
        $data = LocalPermissionsData::validateAndCreate($request->all());
        abort_unless($data->account && $data->client, 422);
        $local->configure($request->user(), $data->only('account', 'client', 'operations', 'classes')->toArray());

        return back();
    }

    public function authorizeDevice(Request $request, AuthorizeLocal $local): RedirectResponse
    {
        $data = LocalPermissionsData::validateAndCreate($request->all());
        abort_unless($data->code && $data->accept !== null && ! $data->account && ! $data->client, 422);
        try {
            $local->consent($request->user(), $data->toArray());
        } catch (HttpExceptionInterface $error) {
            Audit::record('local.consent.denied', 'user', $request->user()->id);
            throw $error;
        }

        return redirect('/asistencia-local');
    }

    public function revoke(Request $request, AuthorizeLocal $local, int $id): RedirectResponse
    {
        $local->revoke($request->user(), $id);

        return redirect('/asistencia-local');
    }

    public function share(Request $request, SharedContent $content): RedirectResponse
    {
        $content->approve($request->user(), FragmentData::validateAndCreate($request->all())->toArray());

        return redirect('/asistencia-local');
    }

    public function cancel(Request $request, SharedContent $content, int $id): RedirectResponse
    {
        $content->cancel($request->user(), $id);

        return redirect('/asistencia-local');
    }

    public function decide(Request $request, ReviewProposals $proposals, int $id): RedirectResponse
    {
        $input = $request->all();
        $data = ProposalData::validateAndCreate($input);
        abort_if((bool) array_diff(array_keys($input), ['action', 'revision', 'text', 'owner_position_id', 'name']), 403);
        try {
            $proposals->decide($request->user(), $id, array_intersect_key($data->toArray(), $input));
        } catch (HttpExceptionInterface $error) {
            Audit::record('local.decision.denied', 'local_proposal', $id);
            throw $error;
        }

        return back();
    }
}
