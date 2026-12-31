<?php

namespace App\Workspace\Actions;

use App\Identity\Models\Position;
use App\Identity\Services\PositionSeparation;
use App\Identity\Services\RaciDistribution;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Data\InventoryReassignmentData;
use App\Workspace\Data\ReassignmentBatchData;
use App\Workspace\Models\PersonalEntry;
use App\Workspace\Policies\InventoryPolicy;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ReassignAssets
{
    public function __construct(private InventoryRegistration $inventory) {}

    /** @return array<string,mixed> */
    public function preview(User $actor, ReassignmentBatchData $batch): array
    {
        return DB::transaction(fn () => $this->prepare($actor, $batch));
    }

    /** @return array<string,mixed> */
    private function prepare(User $actor, ReassignmentBatchData $batch): array
    {
        Position::require($batch->position);
        $items = [];
        $versions = [];
        foreach ($batch->ids as $id) {
            $asset = InventoryPolicy::editable($actor, 'assets', (int) $id, 'reassign');
            PositionSeparation::ensure($batch->position, $asset->custodian_position_id, 'position');
            RaciDistribution::ensureReassignment('assets', $asset, ['owner_position_id' => $batch->position], 'position');
            $versions[$id] = $this->version($asset);
            $items[] = ['id' => $id, 'name' => $asset->name, 'previous' => $asset->owner_position_id];
        }
        $token = (string) Str::uuid();
        PersonalEntry::owned($actor, 'batch')->where('updated_at', '<', now()->subMinutes(15))->delete();
        PersonalEntry::put($actor, 'batch', $token, ['position' => $batch->position, 'versions' => $versions]);

        return compact('items', 'token');
    }

    private function version(object $asset): string
    {
        return hash('sha256', json_encode((array) $asset, JSON_THROW_ON_ERROR));
    }

    /** @return array<string,mixed> */
    public function confirm(User $actor, string $token): array
    {
        return DB::transaction(function () use ($actor, $token) {
            $batch = PersonalEntry::owned($actor, 'batch', $token)->where('updated_at', '>=', now()->subMinutes(15))->lockForUpdate()->first();
            abort_unless($batch !== null, 409);
            $results = [];
            $position = $batch->payload['position'];
            foreach ($batch->payload['versions'] as $id => $version) {
                try {
                    DB::transaction(function () use ($actor, $id, $version, $position) {
                        $asset = InventoryPolicy::editable($actor, 'assets', $id, 'reassign');
                        abort_unless(hash_equals($version, $this->version($asset)), 409);
                        $this->inventory->reassign($actor, 'assets', $id, new InventoryReassignmentData('owner_position_id', $asset->owner_position_id, $position));
                    });
                    $results[] = ['id' => $id, 'updated' => true];
                } catch (ValidationException|HttpExceptionInterface|RecordsNotFoundException $e) {
                    $results[] = ['id' => $id, 'updated' => false];
                    Audit::record('inventory.batch.skipped', 'assets', $id, [], 'denied');
                }
            }
            $batch->delete();

            return compact('results');
        }, 3);
    }
}
