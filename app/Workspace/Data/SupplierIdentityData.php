<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class SupplierIdentityData extends Data
{
    public const POSITION_RULES = [
        'owner_position_id' => 'nullable|integer|min:1',
        'custodian_position_id' => 'nullable|integer|min:1',
    ];

    public function __construct(
        public int $revision,
        public string|Optional|null $legal_name = new Optional,
        public string|Optional|null $trade_name = new Optional,
        public int|Optional|null $owner_position_id = new Optional,
        public int|Optional|null $custodian_position_id = new Optional,
    ) {}

    /** @return array<string, string> */
    public static function rules(ValidationContext $context): array
    {
        // Las fichas anteriores pueden tener solo el nombre histórico.
        $positionsOnly = array_intersect_key($context->payload, self::POSITION_RULES) !== []
            && ! array_key_exists('legal_name', $context->payload) && ! array_key_exists('trade_name', $context->payload);

        return [
            'legal_name' => ($positionsOnly ? '' : 'required_without:trade_name|').'nullable|string|max:180',
            'trade_name' => ($positionsOnly ? '' : 'required_without:legal_name|').'nullable|string|max:180',
            ...self::POSITION_RULES,
            'revision' => 'required|integer|min:1',
        ];
    }
}
