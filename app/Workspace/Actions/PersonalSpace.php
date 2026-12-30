<?php

namespace App\Workspace\Actions;

use App\Models\User;
use App\Workspace\Data\AssetDraftData;
use App\Workspace\Data\SavedViewData;
use App\Workspace\Models\PersonalEntry;
use App\Workspace\Policies\InventoryPolicy;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use App\Workspace\Queries\SearchQuery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PersonalSpace
{
    public function __construct(private SearchQuery $search) {}

    /** @return array<string,mixed> */
    public function read(User $actor): array
    {
        $entries = PersonalEntry::owned($actor, 'record')->latest('updated_at')->orderByDesc('id')->get();
        $visible = $this->search->references($actor, $entries->pluck('ref')->all());
        $records = [];
        foreach ($entries as $entry) {
            if (isset($visible[$entry->ref])) {
                $records[] = ['ref' => $entry->ref, 'favorite' => $entry->payload['favorite'], ...$visible[$entry->ref]];
            }
        }
        $views = [];
        foreach (PersonalEntry::owned($actor, 'view')->orderBy('id')->get() as $entry) {
            $view = $entry->payload;
            $blocked = ! $this->available($actor, $view['module'], $view['options']['company'] ?? null);
            $views[] = ['id' => $entry->id, 'module' => $view['module'], 'name' => $view['name'], 'blocked' => $blocked, 'options' => $blocked ? [] : $view['options']];
        }

        return compact('records', 'views');
    }

    private function available(User $actor, string $module, ?int $company): bool
    {
        if (! $company) {
            return Scope::hasCompanies($actor, 'inventory') || InventoryQuery::visible($actor, $module)->exists();
        }

        return Scope::companies($actor, 'inventory')->contains('id', $company)
            || InventoryQuery::visible($actor, $module)->where('company_id', $company)->exists();
    }

    public function visit(User $actor, string $ref, ?bool $favorite): void
    {
        abort_unless(isset($this->search->references($actor, [$ref])[$ref]), 404);
        DB::transaction(function () use ($actor, $ref, $favorite) {
            $entry = PersonalEntry::owned($actor, 'record', $ref)->lockForUpdate()->first();
            $favorite ??= $entry?->payload['favorite'] ?? false;
            $record = PersonalEntry::put($actor, 'record', $ref, ['favorite' => $favorite]);
            $record->touch();
            $recent = PersonalEntry::owned($actor, 'record')->latest('updated_at')->orderByDesc('id')->get();
            $expired = $recent->reject(fn ($r) => $r->payload['favorite'])->skip(20);
            PersonalEntry::owned($actor, 'record')->whereKey($expired->modelKeys())->delete();
        });
    }

    public function save(User $actor, SavedViewData $view): void
    {
        abort_unless($this->available($actor, $view->module, isset($view->options['company']) ? (int) $view->options['company'] : null), 403);
        $ref = $view->id ? PersonalEntry::owned($actor, 'view')->whereKey($view->id)->firstOrFail()->ref : (string) Str::uuid();
        PersonalEntry::put($actor, 'view', $ref, $view->toArray());
    }

    public function remove(User $actor, int $id): void
    {
        PersonalEntry::owned($actor, 'view')->whereKey($id)->firstOrFail()->delete();
    }

    /** @return array<string,mixed> */
    public function draft(User $actor, int $id, bool $discard, ?AssetDraftData $data): array
    {
        return DB::transaction(function () use ($actor, $id, $discard, $data) {
            $asset = InventoryPolicy::correction($actor, 'assets', $id, true);
            $query = PersonalEntry::owned($actor, 'draft', (string) $id);
            if ($discard) {
                $query->delete();

                return [];
            }
            $saved = $query->first()?->payload;
            $version = InventoryPolicy::revision('assets', $asset);
            abort_if(($saved && $version !== $saved['version']) || ($data && $version !== $data->version), 409);
            if ($data) {
                PersonalEntry::put($actor, 'draft', (string) $id, $data->toArray());
            }

            return $saved ?? [];
        });
    }
}
