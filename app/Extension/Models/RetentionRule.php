<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class RetentionRule extends Model
{
    protected $table = 'retention_rules';

    protected $guarded = ['id'];

    /** @return HasMany<RetentionDecision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(RetentionDecision::class, 'rule_id');
    }
}
