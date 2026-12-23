<?php

namespace App\Identity\Actions;

use App\Identity\Data\CatalogEntryData;
use App\Identity\Models\CatalogEntry;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

final class SaveCatalogEntry
{
    public function __construct(private AccessPolicy $policy) {}

    public function execute(CatalogEntryData $data, ?User $actor = null): int
    {
        return DB::transaction(function () use ($data, $actor): int {
            if (is_array($data->function_ids) || ! $data->duties instanceof Optional) {
                abort_unless($actor && $data->type === 'positions' && $this->policy->isOrganizationOfficer($actor), 403);
            }
            $query = CatalogEntry::forType($data->type);
            $entry = $data->id === null ? $query->newModelInstance() : $query->lockForUpdate()->findOrFail($data->id);
            if ($entry->exists && $entry->revision !== $data->revision) {
                throw ValidationException::withMessages(['revision' => 'El registro cambió. Revisa la versión actual antes de guardar.']);
            }

            $fields = ['name', 'description', 'revision'];
            if ($data->type === 'positions') {
                $fields[] = 'duties';
            }
            $before = $entry->exists ? $entry->only($fields) : null;
            $entry->name = $data->name;
            $entry->description = $data->description instanceof Optional ? ($before['description'] ?? null) : $data->description;
            if (! $data->duties instanceof Optional) {
                $entry->duties = $data->duties;
            }
            $entry->revision = ($before['revision'] ?? 0) + 1;
            try {
                $entry->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => 'Ya existe un registro con ese nombre en este catálogo.']);
            }

            $after = $entry->only($fields);
            if (is_array($data->function_ids)) {
                $functions = array_map('intval', $data->function_ids);
                $previous = $this->syncFunctions($entry->id, $functions);
                if ($before !== null) {
                    $before['function_ids'] = $previous;
                }
                $after['function_ids'] = $functions;
            }
            $event = $entry->wasRecentlyCreated ? 'catalog.created' : 'catalog.updated';
            Audit::record($event, $data->type, $entry->id, ['before' => $before, 'after' => $after]);

            return $entry->id;
        });
    }

    /**
     * La revisión del cargo serializa los cambios del perfil. Las asignaciones se mantienen aparte.
     *
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    private function syncFunctions(int $position, array $ids): array
    {
        $available = CatalogEntry::forType('functions')->whereKey($ids)->sharedLock()->pluck('id')->flip();
        foreach ($ids as $index => $id) {
            if (! $available->has($id)) {
                throw ValidationException::withMessages(["function_ids.$index" => 'La función elegida ya no está disponible.']);
            }
        }
        $links = DB::table('position_functions')->where('position_id', $position);
        $previous = $links->orderBy('function_id')->pluck('function_id')->all();
        $links->whereNotIn('function_id', $ids)->delete();
        DB::table('position_functions')->insert(array_map(fn (int $id) => [
            'position_id' => $position, 'function_id' => $id,
        ], array_diff($ids, $previous)));

        return $previous;
    }
}
