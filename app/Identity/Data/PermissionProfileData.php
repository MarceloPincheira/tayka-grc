<?php

namespace App\Identity\Data;

use Spatie\LaravelData\Data;

final class PermissionProfileData extends Data
{
    /** @param list<string> $permissions */
    public function __construct(
        public string $name,
        public string $description,
        public array $permissions = [],
        public ?int $profile_id = null,
        public ?int $version_id = null,
        public ?int $revision = null,
        public ?int $copy_id = null,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'description' => 'required|string|max:2000',
            'permissions' => 'array|list|max:400',
            'permissions.*' => 'required|string|max:120|distinct:strict',
            'profile_id' => 'nullable|required_with:version_id|integer|min:1',
            'version_id' => 'nullable|integer|min:1',
            'revision' => 'nullable|required_with:version_id|integer|min:1',
            'copy_id' => 'nullable|prohibits:profile_id,version_id|integer|min:1',
        ];
    }
}
