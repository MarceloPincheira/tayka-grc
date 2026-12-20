<?php

namespace App\Compliance;

use App\Models\User;
use App\Support\Audit;
use App\Support\Inbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mime\MimeTypes;
use Throwable;

final class DocumentController
{
    public function create(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->allows('manage', 'document'), 403);
        $policy = $request->input('kind') === 'policy';
        abort_if($policy && ! $user->hasRole('oficial'), 403);
        $data = $request->validate([
            'company_id' => 'required|integer|exists:companies,id', 'document_id' => 'nullable|integer|exists:documents,id',
            'title' => 'required|string|max:255', 'kind' => 'required|in:policy,procedure', 'file' => VersionVault::FILE,
            'valid_from' => 'required|date_format:Y-m-d', 'valid_until' => 'required|date_format:Y-m-d|after_or_equal:valid_from|after_or_equal:today',
            'reader_ids' => 'sometimes|array|max:1000', 'reader_ids.*' => 'integer|distinct|exists:users,id,active,true',
            'confirmation' => 'sometimes|boolean', 'reading_days' => 'required_if:kind,policy|nullable|integer|min:1|max:3650',
            'target_company_id' => 'nullable|integer|exists:companies,id', 'area_id' => 'nullable|integer|exists:areas,id',
            'position_id' => 'nullable|integer|exists:positions,id',
        ]);
        if (isset($data['reader_ids']) && Participants::eligible()->whereIn('id', $data['reader_ids'])->count() !== count($data['reader_ids'])) {
            throw ValidationException::withMessages(['reader_ids' => 'Selecciona únicamente lectores internos habilitados.']);
        }
        $doc = Arr::only($data, ['company_id', 'title', 'kind']);
        $doc['company_id'] = (int) $doc['company_id'];
        $doc['id'] = $data['document_id'] ?? null;
        $fields = Arr::only($data, ['valid_from', 'valid_until']);
        if ($policy) {
            $fields += Arr::only($data, ['confirmation', 'reading_days', 'target_company_id', 'area_id', 'position_id']);
        } else {
            $fields['confirmation'] = false;
        }
        VersionVault::store($user, $data['file'], $doc, $fields, function (object $version) use ($user, $data) {
            abort_unless(DocumentPolicy::manage($user, $version), 403);
            Participants::require($data['reader_ids'] ?? [], 'reader_ids');
            foreach ($data['reader_ids'] ?? [] as $reader) {
                $this->setReader($version->document_id, (int) $reader, true);
            }

            return 'draft';
        });

        return back();
    }

    private function setReader(int $id, int $reader, bool $enabled): void
    {
        $record = DB::table('document_readers')->where('document_id', $id)->where('user_id', $reader)->lockForUpdate()->first();
        if (($record && ! $record->revoked_at) === $enabled) {
            return;
        }
        DB::table('document_readers')->updateOrInsert(['document_id' => $id, 'user_id' => $reader], $enabled
            ? ['granted_at' => now(), 'revoked_at' => null] : ['revoked_at' => now()]);
        Audit::record($enabled ? 'document.grant' : 'document.revoke', 'document', $id, ['user_id' => $reader]);
    }

    public function access(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $doc = DB::table('documents')->whereNull('request_id')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->allows('manage', 'document', $id, $doc->company_id), 403);
            $data = $request->validate(['user_id' => 'required|integer|exists:users,id,active,true', 'enabled' => 'required|boolean']);
            if ($data['enabled']) {
                Participants::require($data['user_id'], 'user_id');
            }
            $this->setReader($id, (int) $data['user_id'], (bool) $data['enabled']);
        });

        return back();
    }

    public function transition(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['action' => 'required|in:review,approve,observe,publish,obsolete',
            'comment' => 'required_if:action,observe|nullable|string|max:4000']);
        if (in_array($data['action'], ['approve', 'publish'])) {
            $candidate = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')->firstOrFail();
            abort_unless($data['action'] === 'approve' ? DocumentPolicy::approve($request->user(), $candidate)
                : DocumentPolicy::manage($request->user(), $candidate), 403);
            VersionVault::verifyForDecision($candidate);
        }
        DB::transaction(function () use ($request, $id, $data) {
            $user = $request->user();
            $v = DocumentPolicy::versions()->where('v.id', $id)->whereNull('doc.request_id')->lockForUpdate()->firstOrFail();
            $action = $data['action'];
            $decision = in_array($action, ['approve', 'observe']);
            abort_unless($decision ? DocumentPolicy::approve($user, $v) : DocumentPolicy::manage($user, $v), 403);
            abort_unless($v->confirmed_at && ! $v->damaged_at, 409);
            [$expected,$next] = match ($action) {
                'review' => ['draft', 'review'],'approve' => ['review', 'approved'],'observe' => ['review', 'observed'],
                'publish' => ['approved', 'published'],'obsolete' => ['published', 'obsolete'],default => abort(422),
            };
            if ($v->status !== $expected) {
                throw ValidationException::withMessages(['action' => 'El estado de esta versión ya cambió. Actualiza la vista.']);
            }
            $update = ['status' => $next];
            if ($decision) {
                $update += ['reviewed_at' => now(), 'reviewer_id' => $user->id, 'comment' => $data['comment'] ?? null];
            }
            if ($action === 'publish') {
                $published = DB::table('document_versions')->where('document_id', $v->document_id)->whereNotNull('published_at');
                if ($v->valid_until < today()->toDateString() || (clone $published)->where('number', '>', $v->number)->exists()) {
                    throw ValidationException::withMessages(['action' => 'Esta versión venció o ya se publicó una versión posterior.']);
                }
                $start = max(today()->toDateString(), $v->valid_from);
                $published->where(fn ($q) => $q->whereNull('obsolete_at')->orWhere('obsolete_at', '>', $start))->update(['obsolete_at' => $start]);
                $update['published_at'] = now();
            }
            if ($action === 'obsolete') {
                abort_if($v->obsolete_at && $v->obsolete_at <= now()->toDateTimeString(), 409);
                $update['obsolete_at'] = now();
            }
            DB::table('document_versions')->where('id', $id)->update($update);
            Audit::record('document.'.$action, 'document_version', $id, ['status' => $next]);
            if ($action === 'approve') {
                foreach (Participants::eligible()->with('roles')->lazyById() as $reader) {
                    if (DocumentPolicy::granted($reader, $v)) {
                        Inbox::send($reader->id, "$v->kind.approved.$id", "Aprobación de $v->title · versión $v->number", '/evidencias?view=lecturas');
                    }
                }
            }
        });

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
            $v = DocumentPolicy::versions()->where('v.id', $id)->where('doc.kind', 'policy')->whereNotNull('v.published_at')->lockForUpdate()->firstOrFail();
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

    public function download(Request $request, int $id): Response
    {
        $v = DocumentPolicy::versions()->where('v.id', $id)->firstOrFail();
        if (! DocumentPolicy::download($request->user(), $v)) {
            Audit::record('version.download.denied', 'document_version', $id);
            abort(403);
        }
        try {
            $bytes = VersionVault::verifiedBytes($v);
        } catch (Throwable $e) {
            report($e);
            abort(409, 'No se pudo verificar la integridad de la versión.');
        }
        Audit::record('version.download', 'document_version', $id);
        $extension = MimeTypes::getDefault()->getExtensions($v->mime)[0] ?? 'bin';

        return response($bytes, 200, [
            'Content-Type' => 'application/octet-stream', 'Content-Disposition' => "attachment; filename=documento-$v->document_id-v$v->number.$extension",
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
