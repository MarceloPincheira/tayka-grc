<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;

final class RecoveryExercise extends Model
{
    protected $table = 'recovery_exercises';

    protected $guarded = ['id'];

    protected $casts = ['actions' => 'array'];
}
