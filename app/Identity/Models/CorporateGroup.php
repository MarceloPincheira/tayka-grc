<?php

namespace App\Identity\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Normalizer;

/** Identidad de la instalación. Las declaraciones conservan su propia versión. */
final class CorporateGroup extends Model
{
    public const GROUP = 1;

    /** Serializa altas y cambios de nombre incluso antes de crear la primera identidad. */
    public static function lockDirectory(): void
    {
        DB::selectOne("select pg_advisory_xact_lock(hashtext('tayka_group_directory'))");
    }

    public static function lockedName(): ?string
    {
        return self::query()->whereKey(self::GROUP)->sharedLock()->value('name');
    }

    public static function matchesCompany(string $groupName, string $companyName): bool
    {
        return self::identityKey($groupName) === self::identityKey($companyName);
    }

    private static function identityKey(string $name): string
    {
        $key = Str::lower(Str::squish($name));
        $plain = Normalizer::normalize($key, Normalizer::FORM_D) ?: $key;

        return Str::replaceStart('grupo ', '', preg_replace('/\p{Mn}/u', '', $plain) ?? $key);
    }

    /** @return array{name:?string,revision:int,registration_company_id:?int} */
    public static function current(): array
    {
        return self::query()->find(self::GROUP)?->only('name', 'revision', 'registration_company_id')
            ?? ['name' => null, 'revision' => 0, 'registration_company_id' => null];
    }

    /** @return array{name:string,company_id:int}|null */
    public static function sharedSgsi(): ?array
    {
        $group = self::current();
        if ($group['registration_company_id'] === null || $group['name'] === null) {
            return null;
        }

        return ['name' => $group['name'], 'company_id' => $group['registration_company_id']];
    }
}
