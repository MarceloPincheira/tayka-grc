<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;

final class TrainingAttempt extends Model
{
    protected $table = 'training_attempts';

    protected $guarded = ['id'];
}
