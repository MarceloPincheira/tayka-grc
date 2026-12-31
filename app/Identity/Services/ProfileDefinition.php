<?php

namespace App\Identity\Services;

use App\Identity\Rbac\Catalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProfileDefinition
{
    /** @return list<string> */
    public static function codes(int $id): array
    {
        return DB::table('permission_profile_items')->where('profile_version_id', $id)->orderBy('code')->pluck('code')->all();
    }

    /** @param list<string> $permissions */
    public static function scopes(array $permissions): string
    {
        if (! $permissions) {
            return '';
        }
        $scopes = ['G', 'E', 'R'];
        $operations = Catalog::operations();
        foreach ($permissions as $code) {
            $scopes = array_intersect($scopes, str_split($operations[$code]['scopes'] ?? ''));
            if (Catalog::root($code) !== Catalog::root($permissions[0])) {
                $scopes = array_diff($scopes, ['R']);
            }
        }

        return implode('', $scopes);
    }

    /** @param list<string> $permissions */
    public static function validate(array $permissions, bool $draft = false): void
    {
        $operations = Catalog::operations();
        foreach ($permissions as $code) {
            if (($operations[$code]['type'] ?? '') !== 'Configurable') {
                throw ValidationException::withMessages(['permissions' => 'Solo se admiten operaciones configurables del catálogo.']);
            }
            if (! $draft && ($missing = array_diff($operations[$code]['requires'], $permissions))) {
                $names = array_map(fn ($key) => $operations[$key]['label'], $missing);
                throw ValidationException::withMessages(['permissions' => 'Agrega los permisos necesarios para «'.$operations[$code]['label'].'» ('.implode(', ', $names).').']);
            }
        }
        if (! $draft && self::scopes($permissions) === '') {
            throw ValidationException::withMessages(['permissions' => 'Selecciona permisos con al menos un alcance común.']);
        }
    }
}
