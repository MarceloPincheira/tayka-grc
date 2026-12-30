<?php

namespace App\Workspace\Actions;

use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Data\AssetCodingData;
use App\Workspace\Models\AssetCoding;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageAssetCoding
{
    public function save(User $actor, ?int $id, AssetCodingData $data): void
    {
        abort_unless($actor->allows('manage', 'inventory', null, null, 'inventory.coding'), 403);
        try {
            DB::transaction(function () use ($id, $data) {
                $coding = $id === null ? new AssetCoding : AssetCoding::query()->lockForUpdate()->findOrFail($id);
                $inUse = $coding->exists && $coding->assets()->exists();
                $coding->fill($data->toArray());
                if ($inUse && $coding->isDirty(['name', 'prefix'])) {
                    $field = $coding->isDirty('prefix') ? 'prefix' : 'name';
                    throw ValidationException::withMessages([$field => 'El tipo y el prefijo se conservan mientras haya activos asociados.']);
                }
                $others = AssetCoding::query()->when($id !== null, fn ($query) => $query->whereKeyNot($id));
                if ((clone $others)->whereRaw('lower(name) = lower(?)', [$data->name])->exists()) {
                    throw ValidationException::withMessages(['name' => 'Ya existe un tipo con ese nombre.']);
                }
                if ($others->where('prefix', $data->prefix)->exists()) {
                    throw ValidationException::withMessages(['prefix' => 'Ese prefijo ya está asignado a otro tipo.']);
                }
                if (! $coding->isDirty()) {
                    return;
                }
                $coding->save();
                Audit::record($id === null ? 'asset_coding.created' : 'asset_coding.updated', 'asset_coding', $coding->id, [
                    'prefix' => $coding->prefix, 'active' => $coding->active,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['prefix' => 'Ya existe una codificación con ese tipo o prefijo.']);
        }
    }
}
