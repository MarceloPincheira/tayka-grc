<?php

namespace App\Compliance\Queries;

use App\Compliance\Data\DocumentTemplateData;
use App\Compliance\Models\DocumentTemplate;
use App\Compliance\Models\DocumentTemplateRevision;
use App\Compliance\Policies\DocumentTemplatePolicy;
use App\Compliance\Services\TemplatePresentation;
use App\Identity\Models\CorporateGroup;
use App\Identity\Models\GroupLogo;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use LengthException;

/** @phpstan-import-type Template from DocumentTemplateRevision */
final class DocumentTemplateQuery
{
    public function preview(User $actor, DocumentTemplateData $data): string
    {
        try {
            $pdf = TemplatePresentation::sample($data->layout, $data->body, $data->name, $data->kind);
        } catch (LengthException) {
            throw ValidationException::withMessages([
                'body' => 'La plantilla es demasiado compleja para la vista previa.',
            ]);
        }

        abort_unless(DocumentTemplatePolicy::manage($actor->refresh()), 403);

        return $pdf;
    }

    /** @return array{templates: list<Template>, group_name: ?string, logo_url: ?string} */
    public function forUser(User $actor): array
    {
        $types = DocumentTemplatePolicy::types($actor);
        abort_unless($types !== [], 403);

        $revisions = DocumentTemplateRevision::current()
            ->with('author:id,name')
            ->whereIn('kind', $types)
            ->orderBy('template_id')
            ->get();

        $templates = $this->present($revisions);
        $logo = $this->visibleLogo($actor, $templates);
        abort_unless(DocumentTemplatePolicy::types($actor->refresh()) === $types, 403);

        return [
            'templates' => $templates,
            'group_name' => CorporateGroup::current()['name'],
            'logo_url' => $logo,
        ];
    }

    /** @param list<Template> $templates */
    private function visibleLogo(User $actor, array $templates): ?string
    {
        if (DocumentTemplatePolicy::manage($actor)) {
            return GroupLogo::settings()['url'];
        }

        foreach ($templates as $template) {
            if ($template['layout']['logoPosition'] !== 'none') {
                return TemplatePresentation::logo($template['layout'])['src'] ?? null;
            }
        }

        return null;
    }

    /** @return list<Template> */
    public function history(User $actor, int $id): array
    {
        abort_unless(DocumentTemplatePolicy::manage($actor), 403);

        $revisions = DocumentTemplate::query()
            ->findOrFail($id)
            ->revisions()
            ->with('author:id,name')
            ->orderByDesc('revision')
            ->get();

        return $this->present($revisions);
    }

    /**
     * @param  iterable<DocumentTemplateRevision>  $revisions
     * @return list<Template>
     */
    private function present(iterable $revisions): array
    {
        $templates = [];
        foreach ($revisions as $revision) {
            $templates[] = $revision->present();
        }

        return $templates;
    }
}
