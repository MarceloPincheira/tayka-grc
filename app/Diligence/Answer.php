<?php

namespace App\Diligence;

use Illuminate\Database\Eloquent\Model;

/**
 * @property list<int> $versions
 * @property list<int> $controls
 */
final class Answer extends Model
{
    protected $table = 'diligence_answers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['versions' => 'array', 'controls' => 'array', 'answered_at' => 'datetime'];
    }
}
