<?php

namespace App\Identity\Actions;

use App\Identity\Data\PermissionProfileData;
use App\Identity\Policies\PrivilegePolicy;
use App\Identity\Rbac\Catalog;
use App\Identity\Services\ProfileDefinition;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PermissionProfiles
{
    private const EDITION = 1;

    public static function install(): void
    {
        DB::transaction(function () {
            foreach (['P02', 'P03', 'P04', 'P05'] as $code) {
                $template = Catalog::profiles()[$code];
                $name = $template['name'];
                DB::table('permission_profiles')->insertOrIgnore([
                    'code' => $code, 'normalized_name' => self::normalize($name), 'created_at' => now(),
                ]);
                $profile = DB::table('permission_profiles')->where('code', $code)->lockForUpdate()->sole();
                $versions = DB::table('permission_profile_versions')->where('profile_id', $profile->id);
                if ((clone $versions)->where('edition', self::EDITION)->exists()) {
                    continue;
                }
                $versions->update(['status' => 'closed']);
                $id = $versions->insertGetId([
                    'profile_id' => $profile->id, 'name' => $name, 'number' => (int) $versions->max('number') + 1,
                    'description' => "Plantilla funcional de $name.", 'edition' => self::EDITION,
                    'status' => $profile->retired_at ? 'closed' : 'published', 'created_at' => now(), 'published_at' => now(),
                ]);
                self::items($id, $template['permissions']);
            }
        });
    }

    /** @param list<string> $codes */
    private static function items(int $id, array $codes): void
    {
        DB::table('permission_profile_items')->insert(array_map(fn ($code) => ['profile_version_id' => $id, 'code' => $code], $codes));
    }

    private static function normalize(string $name): string
    {
        return Str::lower(Str::ascii(Str::squish($name)));
    }

    private static function check(bool $ok, string $field, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    private static function checkName(string $name, ?int $profile): void
    {
        $templates = Catalog::profiles();
        $reserved = ['arranque', 'oficial', 'oficial de seguridad', 'tecnico', 'comite', 'auditor externo', 'administrador tecnico',
            ...array_keys($templates), ...array_column($templates, 'name')];
        self::check($name !== '' && ! in_array($name, array_map(self::normalize(...), $reserved), true), 'name', 'El nombre está reservado para un perfil del sistema.');
        $exists = DB::table('permission_profiles')->where('normalized_name', $name)
            ->when($profile, fn ($q) => $q->where('id', '!=', $profile))->exists();
        $published = DB::table('permission_profile_versions')->where('status', 'published')
            ->when($profile, fn ($q) => $q->where('profile_id', '!=', $profile))
            ->pluck('name')->contains(fn ($title) => self::normalize($title) === $name);
        self::check(! $exists && ! $published, 'name', 'Ya existe un perfil con ese nombre.');
    }

    private static function editable(int $id, int $revision): object
    {
        $version = DB::table('permission_profile_versions')->lockForUpdate()->find($id);
        if (! is_object($version) || $version->status !== 'draft' || $version->revision !== $revision) {
            throw ValidationException::withMessages(['revision' => 'El borrador cambió. Compara la versión guardada antes de volver a enviar tus cambios.']);
        }

        return $version;
    }

    public static function save(User $actor, PermissionProfileData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            PrivilegePolicy::lockAuthority();
            PrivilegePolicy::authorize($actor->refresh());
            $normalized = self::normalize($data->name);
            $profileId = $data->profile_id;
            self::checkName($normalized, $profileId);
            $codes = $data->permissions;
            ProfileDefinition::validate($codes, true);
            if ($data->copy_id) {
                self::check(DB::table('permission_profile_versions')->where('status', 'published')->where('id', $data->copy_id)->exists(),
                    'copy_id', 'Elige una versión funcional publicada.');
                $codes = ProfileDefinition::codes($data->copy_id);
                ProfileDefinition::validate($codes, true);
            }
            $identity = ['normalized_name' => $normalized];
            if ($profileId) {
                $profile = DB::table('permission_profiles')->whereNull('code')->whereNull('retired_at')->lockForUpdate()->find($profileId);
                self::check((bool) $profile, 'profile_id', 'Solo se pueden editar perfiles propios que no se hayan retirado.');
                DB::table('permission_profiles')->where('id', $profileId)->update($identity);
            } else {
                $profileId = DB::table('permission_profiles')->insertGetId($identity + ['created_by' => $actor->id, 'created_at' => now()]);
            }
            $versions = DB::table('permission_profile_versions')->where('profile_id', $profileId);
            $fields = ['name' => Str::squish($data->name), 'description' => $data->description];
            $id = $data->version_id;
            if ($id) {
                $draft = self::editable($id, (int) $data->revision);
                self::check($draft->profile_id === $profileId, 'version_id', 'Revisa la versión del perfil.');
                $versions->where('id', $id)->update($fields + ['revision' => $draft->revision + 1]);
                DB::table('permission_profile_items')->where('profile_version_id', $id)->delete();
            } else {
                self::check(! (clone $versions)->where('status', 'draft')->exists(), 'profile_id', 'El perfil ya tiene un borrador en curso.');
                $id = $versions->insertGetId($fields + [
                    'profile_id' => $profileId, 'number' => (int) $versions->max('number') + 1,
                    'edition' => self::EDITION, 'status' => 'draft', 'created_by' => $actor->id, 'created_at' => now(),
                ]);
            }
            self::items($id, $codes);
            Audit::record('profile.draft', 'permission_profile_version', $id, ['profile_id' => $profileId, 'copy_id' => $data->copy_id, 'permissions' => $codes]);
        });
    }

    public static function publish(User $actor, int $id, int $revision): void
    {
        DB::transaction(function () use ($actor, $id, $revision) {
            PrivilegePolicy::lockAuthority();
            PrivilegePolicy::authorize($actor->refresh());
            $draft = self::editable($id, $revision);
            self::checkName(self::normalize($draft->name), $draft->profile_id);
            $codes = ProfileDefinition::codes($id);
            ProfileDefinition::validate($codes);
            self::close($draft->profile_id);
            DB::table('permission_profile_versions')->where('id', $id)->update([
                'published_by' => $actor->id, 'published_at' => now(), 'status' => 'published',
            ]);
            Audit::record('profile.published', 'permission_profile_version', $id, ['profile_id' => $draft->profile_id, 'permissions' => $codes]);
        });
    }

    public static function retire(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            PrivilegePolicy::lockAuthority();
            PrivilegePolicy::authorize($actor->refresh());
            self::check(DB::table('permission_profiles')->where('id', $id)->whereNull('retired_at')->update(['retired_at' => now()]) === 1,
                'profile_id', 'No se encontró un perfil disponible para retirar.');
            self::close($id, true);
            Audit::record('profile.retired', 'permission_profile', $id);
        });
    }

    private static function close(int $profileId, bool $all = false): void
    {
        $versions = DB::table('permission_profile_versions')->where('profile_id', $profileId)
            ->when(! $all, fn ($q) => $q->where('status', 'published'));
        $ids = $versions->pluck('id');
        $versions->update(['status' => 'closed']);
        DB::table('privilege_requests')->whereIn('profile_version_id', $ids)
            ->whereIn('status', ['pending', 'verification', 'committee'])->update(['status' => 'review', 'updated_at' => now()]);
    }
}
