<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class RecoveryPlan extends Model
{
    protected $table = 'recovery_plans';

    protected $guarded = ['id'];

    /** @return HasMany<RecoveryExercise, $this> */
    public function exercises(): HasMany
    {
        return $this->hasMany(RecoveryExercise::class, 'plan_id');
    }
}
