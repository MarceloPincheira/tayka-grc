<?php

namespace App\Workspace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $ref
 * @property array<string,mixed> $payload
 */
final class PersonalEntry extends Model
{
    protected $fillable = ['user_id', 'kind', 'ref', 'payload'];

    protected $casts = ['payload' => 'encrypted:array'];

    /** @return Builder<self> */
    public static function owned(User $actor, string $kind, ?string $ref = null): Builder
    {
        return self::query()->where('user_id', $actor->id)->where('kind', $kind)
            ->when($ref !== null, fn ($query) => $query->where('ref', $ref));
    }

    /** @param array<string,mixed> $payload */
    public static function put(User $actor, string $kind, string $ref, array $payload): self
    {
        return self::updateOrCreate(['user_id' => $actor->id, 'kind' => $kind, 'ref' => $ref], ['payload' => $payload]);
    }
}
