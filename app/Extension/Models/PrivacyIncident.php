<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $incident_id
 * @property int $proof_id
 */
final class PrivacyIncident extends Model
{
    protected $table = 'privacy_incidents';

    protected $guarded = ['id'];

    protected $casts = ['categories' => 'array'];

    /** @return BelongsToMany<ProcessingActivity, $this> */
    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(ProcessingActivity::class, 'privacy_incidents_activities', 'case_id', 'activity_id');
    }
}
