<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $company_id
 * @property string|null $batch_id
 * @property int|null $decision_id
 * @property int|null $version_id
 * @property string|null $withdrawn_at
 * @property int|null $owner_id
 * @property int|null $owner_position_id
 */
final class LegalObligation extends Model
{
    protected $fillable = [
        'company_id', 'batch_id', 'withdrawn_at', 'decision_id', 'regulation', 'article', 'duty', 'owner_position_id', 'valid_from', 'valid_until',
        'status', 'version_id', 'author_id', 'updated_at',
    ];

    /** @return BelongsTo<ControlDecision, $this> */
    public function decision(): BelongsTo
    {
        return $this->belongsTo(ControlDecision::class);
    }
}
