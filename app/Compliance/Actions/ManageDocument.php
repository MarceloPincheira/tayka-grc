<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\DocumentVersionData;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentDesign;
use App\Compliance\Services\Participants;
use App\Compliance\Services\RichMarkdown;
use App\Compliance\Services\VersionVault;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageDocument
{
    public function create(User $user, DocumentVersionData $data): void
    {
        if ($data->reader_ids && Participants::eligible()->whereIn('id', $data->reader_ids)->count() !== count($data->reader_ids)) {
            throw ValidationException::withMessages(['reader_ids' => 'Selecciona únicamente lectores internos habilitados.']);
        }
        $doc = ['id' => $data->document_id, 'company_id' => $data->company_id, 'title' => $data->title, 'kind' => $data->kind];
        $fields = ['valid_from' => $data->valid_from, 'valid_until' => $data->valid_until, 'source_note' => $data->source_note];
        if (in_array($data->kind, DocumentPolicy::READING_KINDS, true)) {
            $fields += $data->only('confirmation', 'organization_wide', 'reading_days', 'target_company_id', 'area_id', 'position_id')->toArray();
        } else {
            $fields['confirmation'] = false;
        }
        $design = $data->template_revision_id && $data->editor_json !== null
            ? DocumentDesign::prepare($data->template_revision_id, $data->kind, $data->editor_json, $data->base_version_id, $data->page_sections)
            : null;
        if ($design) {
            $fields['classification'] = $data->classification;
        }
        $source = $design ? RichMarkdown::render($design->body) : ($data->file ?? $data->markdown);
        VersionVault::store($user, $source, $doc, $fields, function (object $version) use ($user, $data, $design) {
            abort_unless(DocumentPolicy::manage($user->refresh(), $version)
                && (! in_array($data->kind, DocumentPolicy::READING_KINDS, true) || $user->hasRole('oficial')), 403);
            Participants::require($data->reader_ids, 'reader_ids');
            $design?->save($version);
            foreach ($data->reader_ids as $reader) {
                $this->setReader($version->document_id, (int) $reader, true);
            }

            return 'draft';
        }, $data->base_version_id);
    }

    public function setReader(int $id, int $reader, bool $enabled): void
    {
        $record = DB::table('document_readers')->where('document_id', $id)->where('user_id', $reader)->lockForUpdate()->first();
        if (($record && ! $record->revoked_at) === $enabled) {
            return;
        }
        DB::table('document_readers')->updateOrInsert(['document_id' => $id, 'user_id' => $reader], $enabled
            ? ['granted_at' => now(), 'revoked_at' => null] : ['revoked_at' => now()]);
        Audit::record($enabled ? 'document.grant' : 'document.revoke', 'document', $id, ['user_id' => $reader]);
    }
}
