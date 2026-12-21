<?php

namespace App\Mcp\Data;

use Spatie\LaravelData\Data;

final class ConsultationData extends Data
{
    public function __construct(
        public ?int $empresa_id = null,
        public ?int $despues = null,
        public int $limite = 20,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'empresa_id' => ['sometimes', 'integer:strict', 'min:1'],
            'despues' => ['sometimes', 'integer:strict', 'min:1'],
            'limite' => ['sometimes', 'integer:strict', 'between:1,50'],
        ];
    }
}
