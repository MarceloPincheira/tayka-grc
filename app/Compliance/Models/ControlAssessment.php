<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;

final class ControlAssessment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'owner_position_id', 'implemented', 'measure', 'justification',
        'current_level', 'projected_level', 'projected_reason', 'target_level', 'target_reason',
        'version_id', 'document_version_id', 'author_id', 'created_at',
    ];
}
