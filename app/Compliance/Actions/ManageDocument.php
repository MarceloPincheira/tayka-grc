<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\DocumentVersionData;
use App\Compliance\Data\ReaderAccessData;
use App\Compliance\Models\Document;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentDesign;
use App\Compliance\Services\Participants;
use App\Compliance\Services\RichMarkdown;
use App\Compliance\Services\VersionVault;
use App\Identity\Models\CorporateGroup;
use App\Models\User;
use App\Support\Services\Audit;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageDocument
{
    public function create(User $user, DocumentVersionData $data): void
    {
        $group = CorporateGroup::sharedSgsi();
        $document = [
            'id' => $data->document_id,
            'company_id' => $this->registrationCompany($data, $group['company_id'] ?? null),
            'title' => $data->title,
            'kind' => $data->kind,
        ];
        $target = (object) ['document_id' => $data->document_id, 'company_id' => $document['company_id'], 'kind' => $data->kind];
        $this->authorizeDraft($user, $data, $target);
        $this->validateReaders($data);
        $design = $this->prepareDesign($data);
        $source = $design ? RichMarkdown::render($design->body) : ($data->file ?? $data->markdown);

        VersionVault::store(
            $user,
            $source,
            $document,
            $this->versionFields($data, $design) + ['sgsi_group_name' => $group['name'] ?? null],
            fn (object $version) => $this->confirmDraft($user, $data, $version, $design),
            $data->base_version_id,
        );
    }

    private function registrationCompany(DocumentVersionData $data, ?int $registration): int
    {
        if ($registration === null) {
            return $data->company_id ?? throw ValidationException::withMessages(['company_id' => 'Selecciona una empresa de registro.']);
        }
        if ($data->document_id !== null) {
            // Para una nueva versión, VersionVault comprueba la empresa con la ficha bloqueada.
            return $data->company_id ?? Document::query()->whereNull('request_id')->findOrFail($data->document_id)->company_id;
        }
        if ($data->company_id !== null && $data->company_id !== $registration) {
            throw ValidationException::withMessages(['company_id' => 'La empresa de registro la determina el SGSI del grupo. Actualiza la Biblioteca.']);
        }

        return $registration;
    }

    private function validateReaders(DocumentVersionData $data): void
    {
        if (! $data->reader_ids) {
            return;
        }

        $eligible = Participants::eligible()->whereIn('id', $data->reader_ids)->count();
        if ($eligible !== count($data->reader_ids)) {
            throw ValidationException::withMessages([
                'reader_ids' => 'Selecciona únicamente lectores internos habilitados.',
            ]);
        }
    }

    private function prepareDesign(DocumentVersionData $data): ?DocumentDesign
    {
        if (! $data->template_revision_id || $data->editor_json === null) {
            return null;
        }

        return DocumentDesign::prepare(
            $data->template_revision_id,
            $data->kind,
            $data->editor_json,
            $data->base_version_id,
            $data->page_sections,
        );
    }

    /** @return array<string, scalar|null> */
    private function versionFields(DocumentVersionData $data, ?DocumentDesign $design): array
    {
        $fields = [
            'valid_from' => $data->valid_from,
            'valid_until' => $data->valid_until,
            'source_note' => $data->source_note,
        ];
        if (in_array($data->kind, DocumentPolicy::READING_KINDS, true)) {
            $fields += $data->only(
                'confirmation',
                'organization_wide',
                'reading_days',
                'target_company_id',
                'area_id',
                'position_id',
            )->toArray();
        } else {
            $fields['confirmation'] = false;
        }
        if ($design) {
            $fields['classification'] = $data->classification;
        }

        return $fields;
    }

    private function authorizeDraft(User $user, DocumentVersionData $data, object $version): void
    {
        abort_unless(DocumentPolicy::draft($user, $data->document_id, $version->company_id), 403);
        if ($data->file) {
            abort_unless(DocumentPolicy::manage($user, $version, 'upload'), 403);
        }
        if ($data->reader_ids) {
            abort_unless(DocumentPolicy::manage($user, $version, 'readers'), 403);
        }
        if (in_array($data->kind, DocumentPolicy::READING_KINDS, true)) {
            abort_unless($user->hasRole('oficial'), 403);
        }
    }

    private function confirmDraft(
        User $user,
        DocumentVersionData $data,
        object $version,
        ?DocumentDesign $design,
    ): string {
        $this->authorizeDraft($user->refresh(), $data, $version);
        Participants::require($data->reader_ids, 'reader_ids');
        $design?->save($version);
        foreach ($data->reader_ids as $reader) {
            $this->setReader($version->document_id, (int) $reader, true);
        }

        return 'draft';
    }

    /** @param Closure(): ReaderAccessData $validate */
    public function changeAccess(User $actor, int $id, Closure $validate): void
    {
        DB::transaction(function () use ($actor, $id, $validate) {
            $document = Document::whereNull('request_id')->lockForUpdate()->findOrFail($id);
            abort_unless($actor->allows('manage', 'document', $id, $document->company_id, 'document.readers'), 403);

            $access = $validate();
            if ($access->enabled) {
                Participants::require($access->user_id, 'user_id');
            }

            $this->setReader($id, $access->user_id, $access->enabled);
        });
    }

    private function setReader(int $id, int $reader, bool $enabled): void
    {
        $key = ['document_id' => $id, 'user_id' => $reader];
        $record = DB::table('document_readers')->where($key)->lockForUpdate()->first();
        if (($record && ! $record->revoked_at) === $enabled) {
            return;
        }

        $changes = $enabled ? ['granted_at' => now(), 'revoked_at' => null] : ['revoked_at' => now()];
        DB::table('document_readers')->updateOrInsert($key, $changes);
        Audit::record($enabled ? 'document.grant' : 'document.revoke', 'document', $id, ['user_id' => $reader]);
    }
}
