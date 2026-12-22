<?php

namespace App\Review\Models;

use Illuminate\Database\Eloquent\Model;

/** @property array<string,mixed> $snapshot */
final class ReviewCut extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['snapshot' => 'encrypted:array'];
    }
}
