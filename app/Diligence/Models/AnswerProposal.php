<?php

namespace App\Diligence\Models;

use Illuminate\Database\Eloquent\Model;

/** @property list<array<string,mixed>> $sources */
final class AnswerProposal extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['proposal' => 'encrypted', 'sources' => 'encrypted:array'];
}
