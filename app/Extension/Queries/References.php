<?php

namespace App\Extension\Queries;

use App\Identity\Models\Position;
use App\Models\User;
use App\Workspace\Models\SupplierService;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class References
{
    /** @var array<string,Collection<int,\stdClass>> */
    private array $options = [];

    public function __construct(private User $actor, private int $company) {}

    public function canSelectPeople(): bool
    {
        return $this->actor->allows('manage', 'changes', null, $this->company, 'changes.create')
            || $this->actor->allows('manage', 'changes', null, $this->company, 'changes.update');
    }

    /** @return Collection<int,\stdClass> */
    public function options(string $key): Collection
    {
        return $this->options[$key] ??= $this->read($key)->keyBy('id');
    }

    /** @param array<int,mixed> $ids
     * @return list<\stdClass>
     */
    public function select(string $key, array $ids, bool $require = false): array
    {
        $visible = $ids ? $this->options($key)->only(array_map('intval', $ids))->values()->all() : [];
        abort_if($require && count($visible) !== count($ids), 403);

        return $visible;
    }

    /** @return Collection<int,\stdClass> */
    private function read(string $key): Collection
    {
        $actor = $this->actor;
        $company = $this->company;
        if ($key === 'people') {
            abort_unless($this->canSelectPeople(), 403);

            return Position::current()->where('a.company_id', $company)->distinct()->orderBy('p.name')->get(['p.id', 'p.name']);
        }
        if ($key === 'controls') {
            return Scope::restrict(DB::table('controls')->join('control_decisions as d', 'd.control_id', 'controls.id')
                ->join('control_scopes as s', 's.id', 'd.scope_id')->where('s.company_id', $company),
                $actor, 'control', 'controls.id', 's.company_id')->distinct()->orderBy('controls.name')->get(['controls.id', 'controls.name']);
        }
        if ($key === 'suppliers') {
            $relations = SupplierService::visible($actor)->where('company_id', $company)->toBase()->select('supplier_id', 'criticality')
                ->unionAll(InventoryQuery::visible($actor, 'contracts')->where('company_id', $company)->select('supplier_id', 'criticality'));

            return DB::query()->fromSub($relations, 'r')->join('suppliers as s', 's.id', 'r.supplier_id')->groupBy('s.id', 's.name')
                ->orderBy('s.name')->selectRaw("s.id, s.name, string_agg(distinct r.criticality, ', ') as criticality")->get();
        }
        if ($key === 'incidents' || $key === 'actions') {
            return Scope::restrict(DB::table($key)->where('company_id', $company), $actor, $key, "$key.id", "$key.company_id")
                ->orderBy('name')->get($key === 'actions' ? ['id', 'name', 'due_on', 'owner_position_id', 'progress'] : ['id', 'name']);
        }
        $items = InventoryQuery::visible($actor, $key)->where('company_id', $company)->orderBy('name');
        if ($key === 'services') {
            $contracts = InventoryQuery::visible($actor, 'contracts')->where('company_id', $company)->whereColumn('service_id', 'services.id')
                ->selectRaw("string_agg(distinct criticality, ', ')");

            return $items->select('id', 'name')->selectSub($contracts, 'criticality')->get();
        }

        return $items->get($key === 'assets' ? ['id', 'name', 'criticality'] : ['id', 'name']);
    }
}
