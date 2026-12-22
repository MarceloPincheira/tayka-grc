<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string,mixed> $details
 */
final class ChangeEvent extends Model
{
    protected $table = 'change_events';

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array'];
}
