<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property int|null $owner_position_id */
final class ControlDecision extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<ControlScope, $this> */
    public function scope(): BelongsTo
    {
        return $this->belongsTo(ControlScope::class, 'scope_id');
    }

    /** @return HasMany<ControlAssessment, $this> */
    public function assessments(): HasMany
    {
        return $this->hasMany(ControlAssessment::class, 'decision_id');
    }

    /** @return BelongsToMany<ControlMeasure, $this> */
    public function measures(): BelongsToMany
    {
        return $this->belongsToMany(ControlMeasure::class, 'control_measure_decisions', 'decision_id', 'measure_id');
    }
}
