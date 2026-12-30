<?php

namespace App\Assistance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property list<array<string,mixed>>|null $rows */
final class IntakeBatch extends Model
{
    protected function casts(): array
    {
        return ['rows' => 'encrypted:array'];
    }

    /** @return HasMany<IntakeSource,$this> */
    public function sources(): HasMany
    {
        return $this->hasMany(IntakeSource::class, 'batch_id');
    }
}
