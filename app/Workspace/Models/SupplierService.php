<?php

namespace App\Workspace\Models;

use App\Models\User;
use App\Workspace\Queries\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property int $supplier_id
 * @property int $company_id
 * @property int|null $contracting_company_id
 * @property string|null $starts_on
 * @property string|null $ends_on
 * @property int $revision
 */
final class SupplierService extends Model
{
    protected $fillable = [
        'supplier_id', 'company_id', 'service', 'contracting_company_id', 'owner_position_id',
        'starts_on', 'ends_on', 'criticality', 'evaluation', 'revision',
    ];

    /** @return Builder<self> */
    public static function visible(User $actor): Builder
    {
        return self::query()->whereIn('company_id', Scope::companies($actor, 'inventory', 'view', 'suppliers.view')->pluck('id'));
    }

    /**
     * @param  Collection<int, int>  $allowed
     * @return Collection<int, self>
     */
    public static function listing(Collection $allowed): Collection
    {
        return self::query()->whereIn('company_id', $allowed)->orderBy('service')->orderBy('company_id')->latest('id')
            ->get(['id', 'supplier_id', 'company_id', 'contracting_company_id', 'service', 'owner_position_id',
                'starts_on', 'ends_on', 'criticality', 'evaluation', 'revision'])
            ->each(function (self $row) use ($allowed) {
                $restricted = $row->contracting_company_id !== null && ! $allowed->containsStrict($row->contracting_company_id);
                $row->setAttribute('contracting_restricted', $restricted);
                if ($restricted) {
                    $row->contracting_company_id = null;
                }
            });
    }
}
