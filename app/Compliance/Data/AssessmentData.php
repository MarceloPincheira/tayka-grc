<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class AssessmentData extends Data
{
    public function __construct(
        public int $owner_position_id,
        public bool $implemented,
        public string $justification,
        public ?string $measure = null,
        public ?int $current_level = null,
        public ?int $target_level = null,
        public ?int $document_version_id = null,
        public ?int $version_id = null,
        public ?int $projected_level = null,
        public ?string $projected_reason = null,
        public ?string $target_reason = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(ValidationContext $context): array
    {
        $input = $context->payload;
        $detailed = ($input['detailed'] ?? false) || isset($input['projected_level'])
            || isset($input['projected_reason']) || isset($input['target_reason']);
        $projection = $detailed ? 'required' : 'nullable';
        $rating = $detailed || isset($input['current_level']) || isset($input['target_level']) ? 'required' : 'nullable';
        $level = 'numeric|integer|between:0,5';

        return [
            'owner_position_id' => 'required|integer|min:1',
            'owner_id' => 'missing',
            'implemented' => 'required|boolean',
            'measure' => 'nullable|string|max:4000',
            'justification' => 'required|string|max:4000',
            'detailed' => 'sometimes|boolean',
            'current_level' => "$rating|$level",
            'target_level' => "$rating|$level",
            'projected_level' => "$projection|$level",
            'projected_reason' => "$projection|string|max:4000",
            'target_reason' => "$projection|string|max:4000",
            'document_version_id' => 'nullable|integer',
            'version_id' => "$rating|integer",
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'current_level.required' => 'Indica el nivel actual.',
            'projected_level.required' => 'Indica el nivel proyectado.',
            'target_level.required' => 'Indica el nivel objetivo.',
            '*_level.numeric' => 'Usa un nivel entero de 0 a 5.',
            '*_level.integer' => 'Usa un nivel entero de 0 a 5.',
            '*_level.between' => 'Usa un nivel entero de 0 a 5.',
            'justification.required' => 'Justifica la evaluación actual.',
            'projected_reason.required' => 'Justifica el nivel proyectado.',
            'target_reason.required' => 'Justifica el nivel objetivo.',
            'justification.max' => 'La justificación actual admite hasta 4000 caracteres.',
            'projected_reason.max' => 'La justificación de la proyección admite hasta 4000 caracteres.',
            'target_reason.max' => 'La justificación del objetivo admite hasta 4000 caracteres.',
            'version_id.required' => 'Selecciona una evidencia aprobada y vigente para evaluar la madurez.',
        ];
    }
}
