<?php

namespace App\Diligence\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property list<int> $versions
 * @property list<int> $controls
 * @property int|null $owner_position_id
 */
final class Answer extends Model
{
    protected $table = 'diligence_answers';

    protected $guarded = ['id'];

    protected $hidden = ['owner_id'];

    protected function casts(): array
    {
        return ['versions' => 'array', 'controls' => 'array', 'answered_at' => 'datetime'];
    }
}
