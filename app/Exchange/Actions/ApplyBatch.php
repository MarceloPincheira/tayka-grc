<?php

namespace App\Exchange\Actions;

use App\Exchange\Models\Batch;
use App\Exchange\Policies\ExchangePolicy;
use App\Exchange\Services\ImportPlan;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Actions\Treatment;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type Record array<string, scalar|null>
 * @phpstan-type Snapshot array{action: Record, links: list<Record>, codes: list<Record>, commitments: list<Record>}
 */
final class ApplyBatch
{
    public function __construct(private ExchangePolicy $policy, private ImportPlan $plan, private RiskPolicy $risk, private Treatment $treatment) {}

    /**
     * @param  list<int>  $numbers
     * @param  array<string, string|null>  $fields
     */
    public function correct(User $actor, int $id, array $numbers, array $fields, ?string $choice, string $revision): void
    {
        DB::transaction(function () use ($actor, $id, $numbers, $fields, $choice, $revision) {
            $batch = $this->open($actor, $id, 'correct');
            $current = $this->plan->build($actor, $batch);
            $this->checkRevision($revision, $current);
            $rows = $batch->rows;
            $touched = 0;
            foreach ($rows as $index => $row) {
                if (! in_array($row['number'], $numbers, true) || isset($row['done'])) {
                    continue;
                }
                if (array_diff_key($fields, $row['fields'])) {
                    throw ValidationException::withMessages(['fields' => 'Corrige columnas de la plantilla elegida.']);
                }
                if ($choice !== null) {
                    if (count($numbers) !== 1 || ! isset($current['rows'][$index]['choices'][$choice])) {
                        throw ValidationException::withMessages(['choice' => 'Selecciona una coincidencia disponible para esta fila.']);
                    }
                    $rows[$index]['choice'] = $choice;
                }
                if (array_intersect(['name', 'corporate_code', 'local_code'], array_keys($fields))) {
                    unset($rows[$index]['choice']);
                }
                foreach ($fields as $key => $value) {
                    $rows[$index]['fields'][$key] = trim((string) $value);
                }
                $touched++;
            }
            if ($touched !== count($numbers) || (! $fields && ! $choice)) {
                throw ValidationException::withMessages(['rows' => 'Selecciona filas pendientes y al menos una corrección.']);
            }
            $batch->update(['rows' => $rows]);
            Audit::record('exchange.corrected', 'exchange_batches', $id, ['rows' => $numbers, 'fields' => array_keys($fields), 'choice' => $choice]);
        });
    }

    /**
     * @param  list<int>  $numbers
     * @param  list<string>  $changes
     */
    public function execute(User $actor, int $id, array $numbers, array $changes, string $revision): int
    {
        return DB::transaction(function () use ($actor, $id, $numbers, $changes, $revision) {
            $batch = $this->open($actor, $id, 'apply');
            $current = $this->plan->build($actor, $batch, true);
            $rows = collect($current['rows'])->filter(fn ($row) => ! isset($row['done']));
            $selected = $rows->whereIn('number', $numbers);
            if ($selected->isEmpty()) {
                return 0;
            }
            $this->checkRevision($revision, $current);
            $processed = [];
            foreach ($rows->whereIn('key', $selected->pluck('key'))->groupBy('key') as $key => $group) {
                if ($group->contains(fn ($row) => $row['error'] !== null)) {
                    throw ValidationException::withMessages(['rows' => 'Corrige o desmarca las filas con errores antes de cargar.']);
                }
                $target = str_starts_with($key, 'id:') ? (int) substr($key, 3) : null;
                $first = $group->first()['fields'];
                $values = array_intersect_key($first, array_flip(ImportPlan::VALUES));
                if (($values['progress'] ?? '') === '') {
                    unset($values['progress']);
                }
                $before = null;
                if ($target) {
                    $action = $this->risk->manage($actor, 'actions', $target);
                    abort_unless($action->company_id === $batch->company_id, 403);
                    $before = $this->snapshot($action);
                    $values = array_intersect_key($values, array_flip($changes));
                    if ($this->completesCorrection($action, $values)) {
                        $number = $group->first()['number'];
                        throw ValidationException::withMessages([
                            'progress' => "La acción de la fila $number requiere verificación independiente para llegar al 100 %. Corrige el avance o desmarca ese campo.",
                        ]);
                    }
                }
                if (isset($values['owner_position'])) {
                    $position = (int) Position::query()->where('name', $values['owner_position'])->sharedLock()->value('id');
                    Position::require($position, 'owner_position');
                    unset($values['owner_position']);
                    $values['owner_position_id'] = $position;
                    if ($target) {
                        $values['owner_id'] = null;
                    }
                }
                if (! $target) {
                    $action = $this->treatment->create($actor, $values + ['company_id' => $batch->company_id]);
                    $code = $group->pluck('fields.corporate_code')->first(fn ($value) => $value !== null && $value !== '');
                    if ($code !== null) {
                        $values['corporate_code'] = $code;
                    }
                }
                DB::table('actions')->where('id', $action->id)->update($values + ['updated_at' => now()]);
                foreach ($group as $row) {
                    $fields = $row['fields'];
                    if (($fields['local_code'] ?? '') !== '') {
                        DB::table('exchange_local_codes')->insertOrIgnore(['action_id' => $action->id, 'code' => $fields['local_code']]);
                    }
                    if (($fields['origin_type'] ?? '') !== '') {
                        $link = ['origin_type' => $fields['origin_type'], 'origin_id' => (int) $fields['origin_id']];
                        if (($fields['effect'] ?? '') !== '') {
                            $link['effect'] = $fields['effect'];
                        }
                        $this->treatment->link($actor, $action, $link);
                    }
                    $processed[$row['number']] = $action->id;
                }
                Treatment::checkCommitments($action->id);
                $updated = DB::table('actions')->where('id', $action->id)->firstOrFail();
                DB::table('exchange_changes')->insert([
                    'batch_id' => $id, 'action_id' => $action->id, 'before' => $before ? json_encode($before, JSON_THROW_ON_ERROR) : null,
                    'after' => json_encode($this->snapshot($updated), JSON_THROW_ON_ERROR), 'created_at' => now(),
                ]);
                Audit::record('exchange.applied', 'actions', $action->id, ['batch_id' => $id, 'rows' => $group->pluck('number')->all(), 'fields' => $values]);
            }
            $updatedRows = $batch->rows;
            foreach ($updatedRows as &$row) {
                if (isset($processed[$row['number']])) {
                    $row['done'] = $processed[$row['number']];
                }
            }
            unset($row);
            $batch->update(['rows' => $updatedRows]);

            return count($processed);
        });
    }

    public function reverse(User $actor, int $id, string $reason): int
    {
        return DB::transaction(function () use ($actor, $id, $reason) {
            $batch = $this->open($actor, $id, 'revert');
            $changes = DB::table('exchange_changes')->where('batch_id', $id)->orderByDesc('id')->lockForUpdate()->get();
            if ($changes->isEmpty()) {
                throw ValidationException::withMessages(['batch' => 'La carga no contiene cambios aplicados.']);
            }
            $protected = [];
            foreach ($changes as $change) {
                $action = DB::table('actions')->where('id', $change->action_id)->lockForUpdate()->first();
                $after = json_decode($change->after, true, 512, JSON_THROW_ON_ERROR);
                $before = $change->before ? json_decode($change->before, true, 512, JSON_THROW_ON_ERROR) : null;
                $safe = $action && $action->company_id === $batch->company_id && ! in_array($action->id, $protected, true)
                    && $this->sameValues($this->snapshot($action), $after);
                if ($safe) {
                    $this->risk->manage($actor, 'actions', $action->id);
                    foreach ($after['links'] as $link) {
                        if (! $this->risk->origin($actor, $link['origin_type'], $link['origin_id'], $batch->company_id)) {
                            $safe = false;
                            break;
                        }
                    }
                }
                if ($safe && $before && $this->completesCorrection($action, $before['action'])) {
                    $safe = false;
                }
                if ($safe) {
                    try {
                        DB::transaction(fn () => $this->restore($change->action_id, $before));
                    } catch (QueryException $exception) {
                        if ((string) $exception->getCode() !== '23503') {
                            throw $exception;
                        }
                        $safe = false;
                    }
                }
                if (! $safe) {
                    $protected[] = $change->action_id;
                }
                DB::table('exchange_changes')->where('id', $change->id)->update(['outcome' => $safe ? 'reverted' : 'protected']);
            }
            $batch->update(['reverted_at' => now()]);
            Audit::record('exchange.reverted', 'exchange_batches', $id, ['protected' => $protected, 'reason' => $reason, 'changes' => $changes->count()]);

            return count(array_unique($protected));
        });
    }

    /** @param Record $values */
    private function completesCorrection(object $action, array $values): bool
    {
        return isset($values['progress']) && (int) $values['progress'] !== $action->progress
            && $this->treatment->requiresVerification($action->id, (int) $values['progress']);
    }

    /**
     * JSONB reordena las claves. Conservar la distinción entre números y textos como «001».
     *
     * @param  array<array-key, mixed>  $left
     * @param  array<array-key, mixed>  $right
     */
    private function sameValues(array $left, array $right): bool
    {
        if (count($left) !== count($right)) {
            return false;
        }
        foreach ($left as $key => $value) {
            if (! array_key_exists($key, $right)) {
                return false;
            }
            if (is_array($value) && is_array($right[$key])) {
                if (! $this->sameValues($value, $right[$key])) {
                    return false;
                }
            } elseif ($value !== $right[$key]) {
                return false;
            }
        }

        return true;
    }

    /** @param Snapshot|null $before */
    private function restore(int $id, ?array $before): void
    {
        DB::table('action_origins')->where('action_id', $id)->delete();
        DB::table('exchange_local_codes')->where('action_id', $id)->delete();
        if (! $before) {
            DB::table('actions')->where('id', $id)->delete();

            return;
        }
        DB::table('actions')->where('id', $id)->update($before['action']);
        DB::table('action_origins')->insert($before['links']);
        DB::table('exchange_local_codes')->insert($before['codes']);
        Treatment::checkCommitments($id);
    }

    /** @return Snapshot */
    private function snapshot(object $action): array
    {
        $related = static fn (string $table, string $order) => DB::table($table)->where('action_id', $action->id)
            ->orderBy($order)->orderBy($table === 'action_origins' ? 'origin_id' : 'action_id')->lockForUpdate()
            ->get()->map(fn ($item) => (array) $item)->all();

        return [
            'action' => (array) $action, 'links' => $related('action_origins', 'origin_type'),
            'codes' => $related('exchange_local_codes', 'code'), 'commitments' => $related('action_commitments', 'id'),
        ];
    }

    private function open(User $actor, int $id, string $operation): Batch
    {
        $batch = $this->policy->batch($actor, $id, true, $operation);
        if ($batch->reverted_at) {
            throw ValidationException::withMessages(['batch' => 'Esta carga ya fue revertida.']);
        }
        DB::table('companies')->where('id', $batch->company_id)->lockForUpdate()->firstOrFail();

        return $batch;
    }

    /** @param array{revision: string, ...} $current */
    private function checkRevision(string $revision, array $current): void
    {
        if ($revision !== $current['revision']) {
            throw ValidationException::withMessages(['revision' => 'La vista previa cambió. Actualízala y revisa las diferencias antes de continuar.']);
        }
    }
}
