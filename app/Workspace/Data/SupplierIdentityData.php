<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class SupplierIdentityData extends Data
{
    public function __construct(public int $revision, public ?string $legal_name = null, public ?string $trade_name = null) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'legal_name' => 'required_without:trade_name|nullable|string|max:180',
            'trade_name' => 'required_without:legal_name|nullable|string|max:180',
            'revision' => 'required|integer|min:1',
        ];
    }
}
