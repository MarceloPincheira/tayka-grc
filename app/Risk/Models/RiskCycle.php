<?php

namespace App\Risk\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @phpstan-type CycleRow array{
 *     id: int, name: string, owner: string, inherent: array{id: int, ...}|null, residual: array{id: int, ...}|null,
 *     pending: bool, ready: bool, reviewed: bool, above: bool, strategy: string|null,
 *     justification: string|null, reviewed_by: int|null, reviewed_at: string|null
 * }
 * @phpstan-type CycleSnapshot array{company: string, rows: list<CycleRow>}
 *
 * @property CycleSnapshot|null $snapshot
 */
#[Fillable(['company_id', 'name', 'method', 'starts_on', 'ends_on', 'review_on', 'threshold', 'criteria', 'created_by'])]
final class RiskCycle extends Model
{
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'closed_at' => 'datetime'];
    }

    /** @return BelongsToMany<Risk, $this> */
    public function risks(): BelongsToMany
    {
        return $this->belongsToMany(Risk::class, 'risk_cycle_items', 'cycle_id', 'risk_id');
    }
}
