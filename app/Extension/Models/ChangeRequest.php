<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $company_id
 * @property string $name
 * @property int $owner_position_id
 * @property int $version
 * @property string $status
 */
final class ChangeRequest extends Model
{
    protected $table = 'change_requests';

    protected $guarded = ['id'];

    /** @return HasMany<ChangeVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(ChangeVersion::class, 'record_id');
    }
}
