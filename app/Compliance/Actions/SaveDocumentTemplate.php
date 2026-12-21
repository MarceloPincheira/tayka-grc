<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\DocumentTemplateData;
use App\Compliance\Models\DocumentTemplate;
use App\Compliance\Models\DocumentTemplateRevision;
use App\Compliance\Policies\DocumentTemplatePolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveDocumentTemplate
{
    public function execute(User $actor, DocumentTemplateData $data): DocumentTemplateRevision
    {
        return DB::transaction(function () use ($actor, $data) {
            $template = $data->id ? DocumentTemplate::query()->lockForUpdate()->findOrFail($data->id) : new DocumentTemplate;
            abort_unless(DocumentTemplatePolicy::manage($actor->refresh()), 403);
            if (! $template->exists) {
                $template->saveOrFail();
            }
            $latest = $template->revisions()->orderByDesc('revision')->first(['id', 'revision']);
            if ($latest?->id !== $data->base_revision_id) {
                throw ValidationException::withMessages(['base_revision_id' => 'La plantilla cambió. Abre la última revisión antes de guardar.']);
            }
            $revision = new DocumentTemplateRevision;
            $revision->forceFill([
                'template_id' => $template->id, 'revision' => ($latest->revision ?? 0) + 1,
                'kind' => $data->kind, 'name' => $data->name, 'layout' => $data->layout, 'body' => $data->body,
                'author_id' => $actor->id, 'created_at' => now()->toDateTimeString(),
            ])->saveOrFail();
            Audit::record($latest ? 'document.template.updated' : 'document.template.created', 'document_template', $template->id,
                ['revision_id' => $revision->id, 'revision' => $revision->revision]);

            return $revision;
        });
    }
}
