<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class TrainingAssignment extends Model
{
    protected $table = 'training_assignments';

    protected $guarded = ['id'];

    /** @return HasMany<TrainingAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(TrainingAttempt::class, 'assignment_id');
    }
}
