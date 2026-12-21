<?php

namespace App\Identity\Actions;

use App\Identity\Data\CatalogEntryData;
use App\Identity\Models\CatalogEntry;
use App\Support\Services\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

final class SaveCatalogEntry
{
    public function execute(CatalogEntryData $data): int
    {
        return DB::transaction(function () use ($data): int {
            $query = CatalogEntry::forType($data->type);
            $entry = $data->id === null ? $query->newModelInstance() : $query->lockForUpdate()->findOrFail($data->id);
            if ($entry->exists && $entry->revision !== $data->revision) {
                throw ValidationException::withMessages(['revision' => 'El registro cambió. Revisa la versión actual antes de guardar.']);
            }

            $fields = ['name', 'description', 'revision'];
            $before = $entry->exists ? $entry->only($fields) : null;
            $entry->name = $data->name;
            $entry->description = $data->description instanceof Optional ? ($before['description'] ?? null) : $data->description;
            $entry->revision = ($before['revision'] ?? 0) + 1;
            try {
                $entry->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => 'Ya existe un registro con ese nombre en este catálogo.']);
            }

            $event = $entry->wasRecentlyCreated ? 'catalog.created' : 'catalog.updated';
            Audit::record($event, $data->type, $entry->id, ['before' => $before, 'after' => $entry->only($fields)]);

            return $entry->id;
        });
    }
}
