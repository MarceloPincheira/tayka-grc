<?php

namespace App\Exchange\Models;

use Illuminate\Database\Eloquent\Model;

/** @property array<int,array<string,mixed>> $rows */
final class Batch extends Model
{
    protected $table = 'exchange_batches';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rows' => 'array', 'reverted_at' => 'datetime'];
    }
}
