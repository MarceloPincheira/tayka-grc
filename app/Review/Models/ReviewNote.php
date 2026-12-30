<?php

namespace App\Review\Models;

use Illuminate\Database\Eloquent\Model;

/** @property array<string,mixed> $details */
final class ReviewNote extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['details' => 'encrypted:array'];
    }

    /** @return array<string,mixed> */
    public function present(): array
    {
        return $this->only(['id', 'author_id', 'created_at', 'resolved_by', 'resolved_at', 'accepted']) + $this->details;
    }
}
