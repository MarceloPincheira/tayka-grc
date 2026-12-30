<?php

namespace App\Workspace\Models;

use App\Identity\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Asset extends Model
{
    public const SENSITIVITY = ['Pública', 'Interna', 'Confidencial', 'Restringida'];

    public const CRITICALITY = ['Baja', 'Media', 'Alta', 'Crítica'];

    public static function code(int $id, ?string $prefix): string
    {
        return ($prefix ?? 'ACT').'-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
