<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property list<int|numeric-string> $positions
 * @property list<int|numeric-string> $areas
 * @property int $company_id
 * @property string $name
 * @property int $owner_position_id
 * @property int $version
 * @property int|null $minimum_score
 * @property bool $attendance_required
 * @property string $due_on
 * @property string $starts_on
 */
final class TrainingCampaign extends Model
{
    protected $table = 'training_campaigns';

    protected $guarded = ['id'];

    protected $casts = ['areas' => 'array', 'positions' => 'array'];

    /** @return HasMany<TrainingMaterial, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(TrainingMaterial::class, 'record_id');
    }

    public function currentMaterial(): TrainingMaterial
    {
        return $this->versions()->where('version', $this->version)->sole();
    }

    /** @return HasMany<TrainingAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(TrainingAssignment::class, 'campaign_id');
    }
}
