<?php

namespace App\Assistance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property list<string> $operations
 * @property list<string> $classes
 * @property Carbon $expires_at
 */
final class LocalSession extends Model
{
    protected $hidden = ['verifier', 'digest', 'code'];

    protected function casts(): array
    {
        return ['operations' => 'array', 'classes' => 'array', 'expires_at' => 'datetime'];
    }
}
