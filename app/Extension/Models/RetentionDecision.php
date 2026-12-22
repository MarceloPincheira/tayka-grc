<?php

namespace App\Extension\Models;

use Illuminate\Database\Eloquent\Model;

final class RetentionDecision extends Model
{
    protected $table = 'retention_decisions';

    protected $guarded = ['id'];
}
