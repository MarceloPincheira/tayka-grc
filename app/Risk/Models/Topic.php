<?php

namespace App\Risk\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property Carbon|null $deadline
 * @property Carbon|null $resolved_at
 * @property list<int>|null $electorate
 * @property array<string,mixed>|null $snapshot
 * @property array<string,mixed>|null $current
 * @property bool $can_vote
 * @property Collection<int, \stdClass>|null $votes
 * @property Collection<int, \stdClass>|null $actions
 */
final class Topic extends Model
{
    protected $table = 'committee_topics';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['electorate' => 'array', 'snapshot' => 'array', 'deadline' => 'datetime', 'resolved_at' => 'datetime', 'urgent' => 'boolean'];
    }
}
