<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ManageGroupDeclaration;
use App\Compliance\Data\GroupCertificateData;
use App\Compliance\Data\GroupDeclarationData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class GroupDeclarationController
{
    public function __construct(private ManageGroupDeclaration $declarations) {}

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.declaration'), 403);
        $this->declarations->create($actor, GroupDeclarationData::validateAndCreate($request->all()));

        return back()->with('success', 'Se registró una nueva versión de la declaración del grupo.');
    }

    public function requestCertification(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.request'), 403);
        $this->declarations->requestCertification($actor, $id);

        return back()->with('success', 'Solicitud registrada en Tayka GRC. No se realizó ningún envío externo.');
    }

    public function recordCertificate(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.certify'), 403);
        $this->declarations->recordCertificate($actor, $id, GroupCertificateData::validateAndCreate($request->all()));

        return back()->with('success', 'Se registró el certificado emitido para esta versión.');
    }
}
