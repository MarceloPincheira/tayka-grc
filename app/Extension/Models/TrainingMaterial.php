<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string,mixed> $details
 * @property int $version
 */
final class TrainingMaterial extends Model
{
    protected $table = 'training_materials';

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array'];
}
