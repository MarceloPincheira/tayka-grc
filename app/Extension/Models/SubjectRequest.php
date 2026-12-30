<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string|null $delivered_on
 * @property string $received_on
 * @property int|null $proof_id
 */
final class SubjectRequest extends Model
{
    protected $table = 'subject_requests';

    protected $guarded = ['id'];

    /** @return BelongsToMany<ProcessingActivity, $this> */
    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(ProcessingActivity::class, 'subject_requests_activities', 'case_id', 'activity_id');
    }
}
