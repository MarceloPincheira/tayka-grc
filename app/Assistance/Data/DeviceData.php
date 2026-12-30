<?php

namespace App\Assistance\Data;

use App\Assistance\Services\ConnectorBundle;
use Spatie\LaravelData\Data;

final class DeviceData extends Data
{
    public function __construct(
        public ?string $client = null,
        public ?string $secret = null,
    ) {}

    /** @return array<string,string|list<string>> */
    public static function rules(): array
    {
        return [
            'client' => 'sometimes|required|string|in:'.implode(',', ConnectorBundle::clients()),
            'secret' => ['sometimes', 'required', 'string', 'size:64', 'regex:/^[0-9a-f]+$/D'],
        ];
    }
}
