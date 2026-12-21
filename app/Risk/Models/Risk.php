<?php

namespace App\Risk\Models;

use App\Identity\Models\Position;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int|null $owner_position_id */
#[Fillable(['name', 'company_id', 'method', 'asset_id', 'process_id', 'owner_position_id', 'threat', 'vulnerability'])]
#[Hidden(['owner_id'])]
final class Risk extends Model
{
    /** @return BelongsTo<Position, $this> */
    public function ownerPosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'owner_position_id');
    }
}
