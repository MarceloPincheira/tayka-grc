<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;

final class DocumentTranscription extends Model
{
    public $timestamps = false;

    protected $hidden = ['markdown', 'source_sha256'];

    protected function casts(): array
    {
        return ['markdown' => 'encrypted'];
    }
}
