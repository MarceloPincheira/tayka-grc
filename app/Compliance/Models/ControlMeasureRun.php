<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;

final class ControlMeasureRun extends Model
{
    public $timestamps = false;

    protected $fillable = ['decision_id', 'version_id', 'performed_on', 'results', 'notes', 'author_id', 'created_at'];

    protected $casts = ['results' => 'array', 'approved' => 'boolean', 'reviewed_at' => 'immutable_datetime'];
}
