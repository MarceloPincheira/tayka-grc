<?php

namespace App\Workspace\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'name', 'kind', 'objective', 'unit', 'threshold', 'direction', 'metric'])]
final class Indicator extends Model
{
    /** @return HasMany<Measurement, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }
}
