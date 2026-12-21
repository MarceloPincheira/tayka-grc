<?php

namespace App\Risk\Data;

use Illuminate\Validation\Validator;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class AssessmentData extends Data
{
    /**
     * @param  list<int|numeric-string>  $controls
     * @param  array<array-key, mixed>|null  $factors  RiskScoring valida los valores según la metodología.
     */
    public function __construct(
        public string $kind,
        public string $assessed_on,
        public string $justification,
        public array $controls = [],
        public ?int $scale = null,
        public ?int $likelihood = null,
        public ?int $impact = null,
        public ?array $factors = null,
        public ?int $baseline_id = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(ValidationContext $context): array
    {
        $guided = array_key_exists('factors', $context->payload);
        $inherent = ($context->payload['kind'] ?? null) === 'inherente';

        return [
            'kind' => 'required|string|in:inherente,residual,simulacion',
            'scale' => $guided ? 'missing' : 'required|numeric|integer|between:2,100',
            'likelihood' => $guided ? 'missing' : 'required|numeric|integer|min:1|lte:scale',
            'impact' => $guided ? 'missing' : 'required|numeric|integer|min:1|lte:scale',
            'factors' => $guided ? 'required|array|max:6' : 'missing',
            'baseline_id' => $guided && ! $inherent ? 'required|numeric|integer|min:1' : 'missing',
            'assessed_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'justification' => 'required|string|max:5000',
            'controls' => $guided && $inherent ? 'array|max:0' : 'array|list|max:200',
            'controls.*' => 'numeric|integer|distinct|min:1',
        ];
    }

    public static function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach (array_diff_key($validator->getData(), $validator->getRules(), ['_token' => true]) as $key => $value) {
                $validator->errors()->add($key, 'Esta evaluación contiene un campo no permitido.');
            }
        });
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'baseline_id.required' => 'Selecciona el inherente de referencia para la fecha indicada.',
            'controls.max' => 'Revisa los controles indicados. El inherente guiado se calcula sin controles.',
            'factors.*' => 'Revisa los factores de la evaluación.',
            '*.missing' => 'El campo indicado no corresponde a esta evaluación.',
        ];
    }
}
