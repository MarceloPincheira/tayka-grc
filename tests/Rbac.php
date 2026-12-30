<?php

use App\Identity\Rbac\Catalog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function rbacGrant(User $actor, string $key, int $company, ?int $record = null): int
{
    $profile = str_starts_with($key, 'P0');
    $version = $profile ? DB::table('permission_profile_versions as v')->join('permission_profiles as p', 'v.profile_id', 'p.id')->where('p.code', $key)->value('v.id') : null;

    return DB::table('privilege_requests')->insertGetId([
        'user_id' => $actor->id, 'requested_by' => User::factory()->create()->id, 'resource' => $profile ? 'profile' : 'permission',
        'action' => 'grant', 'scope_kind' => $record ? 'R' : 'E', 'profile_version_id' => $version, 'permission_code' => $profile ? null : $key,
        'resource_id' => $record, 'scope_type' => $record ? ($profile ? 'actions' : Catalog::root($key)) : null,
        'company_id' => $company, 'status' => 'granted', 'starts_at' => now(), 'ends_at' => now()->addDay(), 'reason' => 'Prueba de vigencia',
    ]);
}
