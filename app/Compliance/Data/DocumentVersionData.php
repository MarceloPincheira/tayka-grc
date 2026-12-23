<?php

namespace App\Compliance\Data;

use App\Compliance\Services\VersionVault;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class DocumentVersionData extends Data
{
    /** @param array<array-key, int|numeric-string> $reader_ids */
    public function __construct(
        public ?int $company_id,
        public string $title,
        public string $kind,
        public string $valid_from,
        public ?string $valid_until = null,
        public ?int $document_id = null,
        public ?int $base_version_id = null,
        public ?UploadedFile $file = null,
        public ?string $markdown = null,
        public ?string $source_note = null,
        public array $reader_ids = [],
        public bool $confirmation = true,
        public bool $organization_wide = false,
        public ?int $reading_days = null,
        public ?int $target_company_id = null,
        public ?int $area_id = null,
        public ?int $position_id = null,
        public ?int $template_revision_id = null,
        public ?string $editor_json = null,
        public ?string $page_sections = null,
        public ?string $classification = null,
    ) {}

    /** @return array<string, string|list<string>> */
    public static function rules(ValidationContext $context): array
    {
        $markdown = isset($context->payload['markdown']);
        $designed = isset($context->payload['template_revision_id']) || isset($context->payload['editor_json']);

        $rules = [
            'company_id' => 'nullable|integer|exists:companies,id', 'document_id' => 'nullable|integer|exists:documents,id',
            'sgsi_group_name' => 'missing',
            'title' => ['required', 'string', 'max:255', 'regex:/^[^\x00]+$/u'], 'kind' => 'required|in:policy,procedure,annex',
            'file' => $markdown || $designed ? 'nullable|prohibited|file' : VersionVault::FILE,
            'markdown' => $designed ? 'nullable|prohibited' : 'required_without:file|nullable|string',
            'template_revision_id' => $designed ? 'required|integer|min:1' : 'nullable',
            'editor_json' => $designed ? 'required|string' : 'nullable',
            'page_sections' => $designed ? 'sometimes|required|string|max:8192' : 'missing',
            'classification' => $designed ? 'nullable|string|in:public,internal,confidential,restricted' : 'missing',
            'base_version_id' => isset($context->payload['document_id']) ? 'required|integer|min:1' : 'nullable|prohibited|integer',
            'source_note' => ['nullable', 'string', 'max:500', 'regex:/^[^\x00]+$/u'],
            'valid_from' => 'required|date_format:Y-m-d',
            'valid_until' => 'nullable|date_format:Y-m-d|after_or_equal:valid_from|after_or_equal:today',
            'reader_ids' => 'sometimes|array|max:1000', 'reader_ids.*' => 'integer|distinct|exists:users,id,active,true',
            'confirmation' => 'sometimes|boolean', 'reading_days' => 'required_if:kind,policy,annex|nullable|integer|min:1|max:3650',
            'organization_wide' => 'sometimes|boolean|prohibited_unless:kind,policy,annex',
            'target_company_id' => 'nullable|integer|exists:companies,id', 'area_id' => 'nullable|integer|exists:areas,id',
            'position_id' => 'nullable|integer|exists:positions,id',
        ];
        // La ficha con plantilla solo acepta los campos editables. La tabla siempre se reconstruye en el servidor.
        if ($designed) {
            $extra = array_diff(array_keys($context->payload), array_keys($rules), ['_token']);
            if ($extra !== []) {
                throw ValidationException::withMessages(array_fill_keys($extra, 'Envía solo los campos editables del documento.'));
            }
        }

        return $rules;
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'markdown.required_without' => 'Escribe el contenido en Markdown o adjunta un archivo.',
            'file.prohibited' => 'Elige entre escribir en Markdown y adjuntar un archivo.',
            'base_version_id.required' => 'Abre la última versión del documento antes de editarlo.',
            'source_note.max' => 'La nota de la versión admite hasta 500 caracteres.',
            'classification.in' => 'Selecciona una clasificación válida o deja la versión sin clasificar.',
        ];
    }
}
