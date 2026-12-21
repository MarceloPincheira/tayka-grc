<?php

namespace App\Compliance\Data;

use App\Compliance\Services\VersionVault;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class DocumentVersionData extends Data
{
    public function __construct(
        public int $company_id,
        public string $title,
        public string $kind,
        public string $valid_from,
        public string $valid_until,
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
    ) {}

    public static function rules(ValidationContext $context): array
    {
        $markdown = isset($context->payload['markdown']);

        return [
            'company_id' => 'required|integer|exists:companies,id', 'document_id' => 'nullable|integer|exists:documents,id',
            'title' => ['required', 'string', 'max:255', 'regex:/^[^\x00]+$/u'], 'kind' => 'required|in:policy,procedure,annex',
            'file' => $markdown ? 'nullable|prohibited|file' : VersionVault::FILE,
            'markdown' => 'required_without:file|nullable|string',
            'base_version_id' => isset($context->payload['document_id']) ? 'required|integer|min:1' : 'nullable|prohibited|integer',
            'source_note' => ['nullable', 'string', 'max:500', 'regex:/^[^\x00]+$/u'],
            'valid_from' => 'required|date_format:Y-m-d', 'valid_until' => 'required|date_format:Y-m-d|after_or_equal:valid_from|after_or_equal:today',
            'reader_ids' => 'sometimes|array|max:1000', 'reader_ids.*' => 'integer|distinct|exists:users,id,active,true',
            'confirmation' => 'sometimes|boolean', 'reading_days' => 'required_if:kind,policy,annex|nullable|integer|min:1|max:3650',
            'organization_wide' => 'sometimes|boolean|prohibited_unless:kind,policy,annex',
            'target_company_id' => 'nullable|integer|exists:companies,id', 'area_id' => 'nullable|integer|exists:areas,id',
            'position_id' => 'nullable|integer|exists:positions,id',
        ];
    }

    public static function messages(): array
    {
        return [
            'markdown.required_without' => 'Escribe el contenido en Markdown o adjunta un archivo.',
            'file.prohibited' => 'Elige entre escribir en Markdown y adjuntar un archivo.',
            'base_version_id.required' => 'Abre la última versión del documento antes de editarlo.',
            'source_note.max' => 'La nota de la versión admite hasta 500 caracteres.',
        ];
    }
}
