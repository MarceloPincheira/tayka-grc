<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string,mixed> $details
 * @property int $version
 */
final class ActivityVersion extends Model
{
    protected $table = 'activity_versions';

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array'];

    /** @return HasMany<ImpactAssessment, $this> */
    public function assessments(): HasMany
    {
        return $this->hasMany(ImpactAssessment::class, 'version_id');
    }
}
