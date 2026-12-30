<?php

namespace App\Workspace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

final class AssetCoding extends Model
{
    protected $fillable = ['name', 'prefix', 'active'];

    protected $casts = ['active' => 'boolean'];

    /** @return HasMany<Asset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'kind', 'name');
    }

    public static function requireActive(?string $name, string $field): void
    {
        if (! self::query()->where('name', $name)->where('active', true)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages([$field => 'Selecciona una codificación activa.']);
        }
    }
}
