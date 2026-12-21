<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property list<int|string> $decision_ids
 * @property int|null $owner_position_id
 * @property int|null $owner_id
 */
final class EvidenceSchedule extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'owner_position_id', 'title', 'decision_ids', 'period_from', 'period_until', 'due_on', 'interval_days',
        'next_start', 'requested_by', 'paused_reason',
    ];

    protected function casts(): array
    {
        return ['decision_ids' => 'array'];
    }
}
