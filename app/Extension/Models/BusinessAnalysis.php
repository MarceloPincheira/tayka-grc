<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $company_id
 * @property string $name
 * @property int $owner_position_id
 * @property int $version
 * @property int $process_id
 */
final class BusinessAnalysis extends Model
{
    protected $table = 'business_analyses';

    protected $guarded = ['id'];

    /** @return HasMany<BusinessRevision, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(BusinessRevision::class, 'record_id');
    }

    /** @return HasMany<RecoveryPlan, $this> */
    public function plans(): HasMany
    {
        return $this->hasMany(RecoveryPlan::class, 'record_id');
    }
}
