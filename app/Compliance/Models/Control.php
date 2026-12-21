<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Control extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name'];

    /** @return HasMany<ControlEdition, $this> */
    public function editions(): HasMany
    {
        return $this->hasMany(ControlEdition::class);
    }
}
