<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ControlMeasure extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'procedure', 'steps', 'owner_position_id', 'interval_days', 'first_due_on', 'created_at'];

    protected $casts = ['steps' => 'array'];

    /** @return HasMany<ControlMeasureRun, $this> */
    public function runs(): HasMany
    {
        return $this->hasMany(ControlMeasureRun::class, 'measure_id');
    }
}
