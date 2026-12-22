<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class RecoveryPlanData extends Data
{
    public function __construct(
        public int $version,
        public int $owner_position_id,
        public string $activation,
        public string $resources,
        public string $temporary,
        public string $recovery,
        public string $return_steps,
        public ?UploadedFile $evidence = null,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'version' => 'required|integer|between:1,2147483647',
            'owner_position_id' => 'required|integer|between:1,2147483647',
            'activation' => 'required|string|max:4000',
            'resources' => 'required|string|max:4000',
            'temporary' => 'required|string|max:4000',
            'recovery' => 'required|string|max:4000',
            'return_steps' => 'required|string|max:4000',
            'evidence' => 'nullable|file|mimes:txt,pdf,png,jpg,jpeg|max:3072',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
