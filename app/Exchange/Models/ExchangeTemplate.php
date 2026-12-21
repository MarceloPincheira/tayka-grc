<?php

namespace App\Exchange\Models;

use App\Exchange\Data\TemplateData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @phpstan-import-type Column from TemplateData
 *
 * @property list<Column> $columns
 */
final class ExchangeTemplate extends Model
{
    protected $fillable = ['company_id', 'user_id', 'name', 'columns'];

    protected function casts(): array
    {
        return ['columns' => 'array'];
    }

    /** @param Builder<self> $query */
    public function scopeForCompany(Builder $query, int $company): void
    {
        $query->where('company_id', $company);
    }

    public function compatible(): bool
    {
        return TemplateData::compatible($this->columns);
    }
}
