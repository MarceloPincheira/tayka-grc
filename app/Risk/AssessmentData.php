<?php

namespace App\Risk;

use Spatie\LaravelData\Data;

final class AssessmentData extends Data
{
    public function __construct(
        public string $kind,
        public int $scale,
        public int $likelihood,
        public int $impact,
        public string $assessed_on,
        public string $justification,
        public array $controls = [],
    ) {}

    public static function rules(): array
    {
        return [
            'kind' => 'required|in:inherente,residual,simulacion',
            'scale' => 'required|integer|between:2,100',
            'likelihood' => 'required|integer|min:1|lte:scale',
            'impact' => 'required|integer|min:1|lte:scale',
            'assessed_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'justification' => 'required|string|max:5000',
            'controls' => 'array|list|max:200',
            'controls.*' => 'integer|distinct|min:1',
        ];
    }
}
