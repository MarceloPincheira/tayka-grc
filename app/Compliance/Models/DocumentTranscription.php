<?php

namespace App\Compliance\Models;

use App\Compliance\Services\RichDocument;
use Illuminate\Database\Eloquent\Model;

/**
 * @phpstan-import-type EditorNode from RichDocument
 *
 * @property EditorNode|null $editor_json
 */
final class DocumentTranscription extends Model
{
    public $timestamps = false;

    protected $hidden = ['markdown', 'editor_json', 'source_sha256'];

    protected function casts(): array
    {
        return ['markdown' => 'encrypted', 'editor_json' => 'encrypted:array'];
    }
}
