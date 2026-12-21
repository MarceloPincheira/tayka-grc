<?php

namespace App\Compliance\Data;

use App\Compliance\Services\DocumentSections;
use App\Compliance\Services\RichDocument;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class DocumentTemplateData extends Data
{
    /**
     * @param  array<string, mixed>  $layout
     * @param  array<array-key, mixed>  $body
     */
    public function __construct(
        public string $name,
        public string $kind,
        public array $layout,
        public array $body,
        public ?int $id = null,
        public ?int $base_revision_id = null,
    ) {
        $this->name = trim($name);
        $this->layout = DocumentSections::template($layout);
        $this->body = RichDocument::validated($body, 'body');
    }

    /** @return array<string, string|list<string>> */
    public static function rules(ValidationContext $context): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'regex:/^[^\p{Cc}]+$/u'],
            'kind' => 'required|in:policy,procedure,annex',
            'id' => 'nullable|integer|min:1',
            'base_revision_id' => isset($context->payload['id']) ? 'required|integer|min:1' : 'nullable|prohibited',
            'layout' => 'required|array:paper,orientation,margins,fontFamily,fontSize,color,header,footer,headerStyle,footerStyle,before,after,logoPosition,logoAlign,logoWidth,logoPlacement',
            'layout.paper' => 'required|in:A4,Letter',
            'layout.orientation' => 'required|in:portrait,landscape',
            'layout.margins' => 'required|array:top,right,bottom,left|required_array_keys:top,right,bottom,left',
            'layout.margins.*' => 'required|integer|between:15,35',
            'layout.fontFamily' => 'required|string|in:Arial,Times New Roman,Courier New',
            'layout.fontSize' => 'required|integer|between:9,16',
            'layout.color' => ['required', 'string', 'regex:/^#[a-f0-9]{6}\\z/i'],
            'layout.header' => 'present|nullable|string|max:180', 'layout.footer' => 'present|nullable|string|max:180',
            'layout.before' => 'present|nullable|string|max:2000', 'layout.after' => 'present|nullable|string|max:2000',
            'body' => 'required|array',
        ];
    }
}
