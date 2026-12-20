<?php

namespace App\Risk;

use Spatie\LaravelData\Data;

final class RiskData extends Data
{
    public function __construct(
        public string $name,
        public int $company_id,
        public int $asset_id,
        public int $owner_position_id,
        public string $threat,
        public string $vulnerability,
        public array $controls = [],
    ) {}

    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'company_id' => 'required|integer|min:1',
            'asset_id' => 'required|integer|min:1',
            'owner_position_id' => 'required|integer|min:1',
            'owner_id' => 'missing',
            'threat' => 'required|string|max:5000',
            'vulnerability' => 'required|string|max:5000',
            'controls' => 'array|list|max:200',
            'controls.*' => 'integer|distinct|min:1',
        ];
    }
}
