<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string,mixed> $details
 * @property int $version
 */
final class ChangeVersion extends Model
{
    protected $table = 'change_versions';

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array'];

    /** @return HasMany<ChangeEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ChangeEvent::class, 'version_id');
    }
}
