<?php

namespace App\Compliance\Http\Controllers;

use App\Compliance\Actions\ManageDocument;
use App\Compliance\Actions\TransitionDocument;
use App\Compliance\Data\DocumentTransitionData;
use App\Compliance\Data\DocumentVersionData;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\DocumentTemplatePolicy;
use App\Compliance\Queries\DocumentVersionRows;
use App\Compliance\Services\DocumentDesign;
use App\Compliance\Services\DocumentLogo;
use App\Compliance\Services\Participants;
use App\Compliance\Services\TemplatePresentation;
use App\Compliance\Services\VersionVault;
use App\Identity\Models\GroupLogo;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mime\MimeTypes;
use Throwable;

final class DocumentController
{
    public function create(Request $request, ManageDocument $documents): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->allows('manage', 'document'), 403);
        abort_if(in_array($request->input('kind'), DocumentPolicy::READING_KINDS, true) && ! $user->hasRole('oficial'), 403);
        $documents->create($user, DocumentVersionData::validateAndCreate($request->all()));

        return back();
    }

    public function access(Request $request, int $id, ManageDocument $documents): RedirectResponse
    {
        DB::transaction(function () use ($request, $id, $documents) {
            $doc = DB::table('documents')->whereNull('request_id')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->allows('manage', 'document', $id, $doc->company_id), 403);
            $data = $request->validate(['user_id' => 'required|integer|exists:users,id,active,true', 'enabled' => 'required|boolean']);
            if ($data['enabled']) {
                Participants::require($data['user_id'], 'user_id');
            }
            $documents->setReader($id, (int) $data['user_id'], (bool) $data['enabled']);
        });

        return back();
    }

    public function transition(Request $request, int $id, TransitionDocument $transition): RedirectResponse
    {
        $transition->execute($request->user(), $id, DocumentTransitionData::validateAndCreate($request->all()));

        return back();
    }

    public function read(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = $request->user();
            $version = DocumentPolicy::current()->where('v.id', $id)->lockForUpdate()->firstOrFail();
            $grant = DocumentPolicy::granted($user, $version);
            abort_unless($grant && DocumentPolicy::deadline($user, $version, $grant), 403);
            $this->record($id, $user, ['user_id' => $user->id, 'person_id' => $user->person_id, 'read_on' => today()->toDateString()]);
        });

        return back();
    }

    public function external(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = $request->user();
            $v = DocumentPolicy::versions()->where('v.id', $id)->whereIn('doc.kind', DocumentPolicy::READING_KINDS)->whereNotNull('v.published_at')->lockForUpdate()->firstOrFail();
            abort_unless(DocumentPolicy::manage($user, $v), 403);
            $data = $request->validate(['person_id' => 'required|integer|exists:people,id,terminated_at,NULL|unique:users,person_id',
                'proof' => 'required|string|max:4000', 'read_on' => 'required|date_format:Y-m-d|before_or_equal:today']);
            if ($data['read_on'] < max(substr($v->published_at, 0, 10), $v->valid_from) || $data['read_on'] > $v->valid_until
                || ($v->obsolete_at && $data['read_on'] >= substr($v->obsolete_at, 0, 10)) || $v->damaged_at) {
                throw ValidationException::withMessages(['read_on' => 'La versión debía estar publicada y vigente al leerla.']);
            }
            $this->record($id, $user, $data);
        });

        return back();
    }

    private function record(int $id, User $user, array $data): void
    {
        if (! DB::table('document_readings')->insertOrIgnore($data + ['version_id' => $id, 'author_id' => $user->id, 'created_at' => now()])) {
            throw ValidationException::withMessages(['read_on' => 'Esta lectura ya quedó registrada.']);
        }
        Audit::record('document.read', 'document_version', $id, ['person_id' => $data['person_id'] ?? null, 'read_on' => $data['read_on']]);
    }

    private function authorizedVersion(User $user, int $id, bool $preview): object
    {
        $v = DocumentPolicy::versions()->where('v.id', $id)->firstOrFail();
        if (! DocumentPolicy::download($user, $v)) {
            Audit::record($preview ? 'version.preview.denied' : 'version.download.denied', 'document_version', $id);
            abort(403);
        }
        if ($preview && ! DocumentPolicy::previewable($v)) {
            Audit::record('version.preview.failed', 'document_version', $id);
            abort(415, 'El formato o el tamaño no permite la lectura en línea.');
        }

        return $v;
    }

    /** @return array{object, string} */
    private function verifiedContent(User $user, int $id, bool $preview): array
    {
        $v = $this->authorizedVersion($user, $id, $preview);
        try {
            $bytes = VersionVault::verifiedBytes($v);
        } catch (Throwable $e) {
            report($e);
            if ($preview) {
                Audit::record('version.preview.failed', 'document_version', $id);
            }
            abort(409, 'No se pudo verificar la integridad de la versión.');
        }
        // La concesión o la vigencia pueden haber cambiado mientras se consultaba el almacén privado.
        $this->authorizedVersion($user->refresh(), $id, $preview);

        return [$v, $bytes];
    }

    public function preview(Request $request, int $id): JsonResponse
    {
        [$v, $bytes] = $this->verifiedContent($request->user(), $id, preview: true);
        if (! mb_check_encoding($bytes, 'UTF-8') || str_contains($bytes, "\0")) {
            Audit::record('version.preview.failed', 'document_version', $id);
            abort(415, 'La vista requiere texto UTF-8.');
        }
        $design = $v->mime === VersionVault::MARKDOWN && $v->request_id === null ? DocumentDesign::forVersion($id) : null;
        if ($design !== null) {
            $design['fields'] = TemplatePresentation::fields($v);
            $design['classification'] = $v->classification;
            $design['version_rows'] = DocumentVersionRows::forVersion($v);
            $design['logo_url'] = TemplatePresentation::logo($design['template']['layout'])['src'] ?? null;
            $actor = $request->user()->refresh();
            $this->authorizedVersion($actor, $id, preview: true);
            if (! in_array($v->kind, DocumentTemplatePolicy::types($actor), true)) {
                unset($design['template']['body']);
            }
        }
        Audit::record('version.preview', 'document_version', $id);

        return response()->json([
            'id' => $v->id, 'title' => $v->title, 'number' => $v->number, 'mime' => $v->mime, 'content' => $bytes,
            ...($design ?? []),
            ...(! $design && $v->mime === VersionVault::MARKDOWN && $v->request_id === null && GroupLogo::configured()
                ? ['logo_available' => true] : []),
        ], 200, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function download(Request $request, int $id): Response
    {
        $request->validate(['logo' => 'sometimes|boolean', 'plantilla' => 'sometimes|boolean']);
        $designed = $request->boolean('plantilla');
        abort_if($designed && $request->boolean('logo'), 422);
        [$v, $bytes] = $this->verifiedContent($request->user(), $id, preview: false);
        $logo = $request->boolean('logo') && $v->mime === VersionVault::MARKDOWN && $v->request_id === null
            ? DocumentLogo::current() : null;
        if ($designed) {
            abort_unless($v->mime === VersionVault::MARKDOWN && $v->request_id === null, 404);
            try {
                $sheet = TemplatePresentation::forVersion($v);
                abort_unless($sheet !== null, 404);
                $bytes = $sheet->markdown();
            } catch (\LengthException) {
                abort(422, 'Demasiado contenido para esta presentación.');
            }
        } elseif ($logo) {
            $bytes = $logo->markdown($bytes);
        }
        if ($designed || $logo) {
            $this->authorizedVersion($request->user()->refresh(), $id, preview: false);
        }
        Audit::record('version.download', 'document_version', $id, $designed ? ['template' => true] : ($logo ? ['logo' => true] : []));
        $extension = $v->mime === VersionVault::MARKDOWN ? 'md' : (MimeTypes::getDefault()->getExtensions($v->mime)[0] ?? 'bin');
        $suffix = $designed ? '-con-plantilla' : ($logo ? '-con-logo' : '');

        return response($bytes, 200, [
            'Content-Type' => 'application/octet-stream', 'Content-Disposition' => "attachment; filename=documento-$v->document_id-v$v->number$suffix.$extension",
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
