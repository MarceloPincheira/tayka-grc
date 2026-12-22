<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $company_id
 * @property string $name
 * @property int $owner_position_id
 * @property int $version
 */
final class ProcessingActivity extends Model
{
    protected $table = 'processing_activities';

    protected $guarded = ['id'];

    /** @return HasMany<ActivityVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(ActivityVersion::class, 'record_id');
    }
}
