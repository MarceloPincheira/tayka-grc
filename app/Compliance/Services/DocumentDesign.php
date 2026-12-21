<?php

namespace App\Compliance\Services;

use App\Compliance\Models\DocumentTemplateRevision;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;

/**
 * Una versión confirmada conserva siempre la misma revisión y su propio cuerpo editable.
 *
 * @phpstan-import-type Template from DocumentTemplateRevision
 * @phpstan-import-type PageSections from DocumentSections
 * @phpstan-import-type EditorNode from RichDocument
 */
final readonly class DocumentDesign
{
    /**
     * @param  EditorNode  $body
     * @param  PageSections  $sections
     */
    private function __construct(public int $revisionId, public array $body, private array $sections) {}

    public static function prepare(int $revisionId, string $kind, string $json, ?int $base, ?string $sections = null): self
    {
        $revision = DocumentTemplateRevision::query()->find($revisionId, ['id', 'kind', 'template_id', 'layout']);
        if (! $revision || $revision->kind !== $kind) {
            throw ValidationException::withMessages(['template_revision_id' => 'Elige una plantilla del mismo tipo de documento.']);
        }
        $inherited = $base && DB::table('document_designs')->where('version_id', $base)->where('template_revision_id', $revisionId)->exists();
        if (! $inherited && ! DocumentTemplateRevision::current()->whereKey($revisionId)->exists()) {
            throw ValidationException::withMessages(['template_revision_id' => 'La plantilla cambió o se retiró. Elige una plantilla vigente antes de guardar.']);
        }

        $changes = $sections === null ? [] : DocumentSections::differences($sections, $revision->layout);

        return new self($revisionId, RichDocument::decode($json), $changes);
    }

    public function save(object $version): void
    {
        $editor = ['id' => $version->id, 'source' => $version->sha256, 'revision' => $this->revisionId, 'body' => $this->body];
        if ($this->sections) {
            $editor['page_sections'] = $this->sections;
        }
        DB::table('document_designs')->insert([
            'version_id' => $version->id, 'template_revision_id' => $this->revisionId,
            'editor' => Crypt::encryptString(json_encode($editor, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
        ]);
    }

    /** @return array{template: Template, editor_json: EditorNode, page_sections?: PageSections}|null */
    public static function forVersion(int $versionId): ?array
    {
        $row = DB::table('document_designs as d')->join('document_versions as v', 'v.id', '=', 'd.version_id')
            ->where('d.version_id', $versionId)->first(['d.template_revision_id', 'd.editor', 'v.sha256']);
        if (! $row) {
            return null;
        }
        try {
            $editor = json_decode(Crypt::decryptString($row->editor), true, 128, JSON_THROW_ON_ERROR);
            abort_unless($editor['id'] === $versionId && $editor['source'] === $row->sha256 && $editor['revision'] === $row->template_revision_id, 409);
            $template = DocumentTemplateRevision::query()->findOrFail($row->template_revision_id);

            return [
                'template' => $template->present(), 'editor_json' => $editor['body'],
                ...(isset($editor['page_sections']) ? ['page_sections' => $editor['page_sections']] : []),
            ];
        } catch (DecryptException|JsonException) {
            abort(409, 'No se pudo comprobar el diseño de esta versión.');
        }
    }
}
