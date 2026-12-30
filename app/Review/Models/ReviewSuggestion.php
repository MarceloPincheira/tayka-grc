<?php

namespace App\Review\Models;

use Illuminate\Database\Eloquent\Model;

/** @property list<array<string,mixed>> $sources */
final class ReviewSuggestion extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['sources' => 'encrypted:array', 'text' => 'encrypted', 'decision' => 'encrypted'];
    }
}
