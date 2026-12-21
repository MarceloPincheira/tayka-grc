<?php

namespace App\Identity\Models;

use App\Identity\Data\CorporateGroupData;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Identidad de la instalación. Las declaraciones conservan su propia versión. */
final class CorporateGroup extends Model
{
    private const GROUP = 1;

    /** @return array{name:?string,revision:int} */
    public static function current(): array
    {
        return self::query()->find(self::GROUP, ['name', 'revision'])?->only('name', 'revision')
            ?? ['name' => null, 'revision' => 0];
    }

    public static function rename(User $actor, CorporateGroupData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            abort_unless(app(AccessPolicy::class)->administer($actor), 403);
            $next = ['name' => $data->name, 'revision' => $data->revision + 1];
            $before = self::current();
            $saved = $data->revision === 0
                ? self::query()->insertOrIgnore(['id' => self::GROUP, 'created_at' => now(), 'updated_at' => now()] + $next)
                : self::query()->whereKey(self::GROUP)->where('revision', $data->revision)->update($next);
            if (! $saved) {
                throw ValidationException::withMessages(['revision' => 'El nombre del grupo cambió. Actualiza la página antes de editar.']);
            }
            Audit::record('organization.group.updated', 'corporate_group', self::GROUP, ['before' => $before, 'after' => $next]);
        });
    }
}
