<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class CorporateGroupData extends Data
{
    public function __construct(
        public ?string $name,
        public int $revision,
        public ?bool $shared_sgsi = null,
        public ?int $registration_company_id = null,
        public bool $enabled = true,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'enabled' => 'sometimes|required|boolean',
            'name' => 'required_unless:enabled,false,0|prohibited_if:enabled,false,0|nullable|string|max:255',
            'revision' => 'required|integer|min:0',
            'shared_sgsi' => 'sometimes|required|boolean|declined_if:enabled,false,0',
            'registration_company_id' => 'required_if:shared_sgsi,true,1|prohibited_if:enabled,false,0|nullable|integer|exists:companies,id',
        ];
    }
}
