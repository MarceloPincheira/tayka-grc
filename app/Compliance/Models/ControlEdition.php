<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ControlEdition extends Model
{
    public $timestamps = false;

    protected $fillable = ['framework', 'edition', 'guidance'];

    /** @return BelongsTo<Control, $this> */
    public function control(): BelongsTo
    {
        return $this->belongsTo(Control::class);
    }
}
