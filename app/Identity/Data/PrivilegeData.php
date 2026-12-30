<?php

namespace App\Identity\Data;

use App\Identity\Policies\AccessPolicy;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class PrivilegeData extends Data
{
    public function __construct(
        public int $user_id,
        public string $resource,
        public string $action,
        public string $reason,
        public ?int $resource_id = null,
        public ?int $company_id = null,
        public ?string $starts_at = null,
        public ?string $ends_at = null,
        public ?string $slack_url = null,
        public ?string $inventory_type = null,
        public ?int $profile_version_id = null,
        public ?string $permission_code = null,
        public ?string $scope_kind = null,
        public ?string $scope_type = null,
        public ?int $supersedes_id = null,
        public bool $group_confirmed = false,
        public bool $indefinite = false,
    ) {}

    /** @return array<string, string|list<string|Exists|In>> */
    public static function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('active', true)],
            'resource' => ['required', Rule::in([...AccessPolicy::ROLES, 'profile', 'permission', 'auditor'])],
            'action' => ['required', Rule::in(['grant', 'remove'])],
            'reason' => 'required|string|min:5|max:1000',
            'resource_id' => 'nullable|integer|min:1',
            'inventory_type' => ['nullable', 'string', Rule::in(AccessPolicy::INVENTORY_TYPES)],
            'company_id' => 'nullable|integer|exists:companies,id',
            'profile_version_id' => 'nullable|integer|min:1',
            'permission_code' => 'nullable|string|max:120',
            'scope_kind' => 'nullable|string|in:G,E,R',
            'scope_type' => 'nullable|string|max:100',
            'supersedes_id' => 'nullable|integer|min:1',
            'group_confirmed' => 'sometimes|boolean',
            'indefinite' => 'sometimes|boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:now',
            'slack_url' => ['nullable', 'url:https', 'max:1024', 'regex:~^https://[a-z0-9][a-z0-9-]*\.slack\.com/archives/[a-zA-Z0-9]+/p[0-9]+(?:\?[^#\s]*)?$~D'],
        ];
    }
}
