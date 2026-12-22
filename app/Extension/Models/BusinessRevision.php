<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string,mixed> $details
 * @property int $version
 */
final class BusinessRevision extends Model
{
    protected $table = 'business_revisions';

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array'];
}
