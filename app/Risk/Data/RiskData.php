<?php

namespace App\Risk\Data;

use Spatie\LaravelData\Data;

final class RiskData extends Data
{
    /** @param list<int|numeric-string> $controls */
    public function __construct(
        public string $name,
        public int $company_id,
        public int $owner_position_id,
        public string $threat,
        public string $vulnerability,
        public string $method = 'simple',
        public ?int $asset_id = null,
        public ?int $process_id = null,
        public array $controls = [],
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'company_id' => 'required|integer|min:1',
            'method' => 'sometimes|required|string|in:simple,asset,process',
            'asset_id' => 'required_unless:method,process|prohibited_if:method,process|nullable|integer|min:1',
            'process_id' => 'required_if:method,process|prohibited_unless:method,process|nullable|integer|min:1',
            'owner_position_id' => 'required|integer|min:1',
            'owner_id' => 'missing',
            'threat' => 'required|string|max:5000',
            'vulnerability' => 'required|string|max:5000',
            'controls' => 'array|list|max:200',
            'controls.*' => 'integer|distinct|min:1',
        ];
    }
}
