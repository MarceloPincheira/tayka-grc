<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class DocumentTemplate extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    /** @return HasMany<DocumentTemplateRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(DocumentTemplateRevision::class, 'template_id');
    }
}
