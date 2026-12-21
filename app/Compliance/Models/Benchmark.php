<?php

namespace App\Compliance\Models;

use App\Workspace\Models\Asset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Benchmark extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'asset_id', 'technology', 'profile', 'version', 'tested_on',
        'source', 'result', 'author_id', 'import_key',
    ];

    /** @return BelongsTo<Asset, $this> */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
