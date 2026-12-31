<?php

namespace App\Assistance\Actions;

use App\Assistance\Data\CorrectionData;
use App\Assistance\Data\DateResolutionData;
use App\Assistance\Data\MappingData;
use App\Assistance\Data\SelectionData;
use App\Assistance\Models\IntakeBatch;
use App\Assistance\Policies\IntakePolicy;
use App\Assistance\Services\IntakePlan;
use App\Assistance\Services\IntakeRecords;
use App\Assistance\Services\WorkbookReader;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class ManageIntake
{
    public function __construct(private WorkbookReader $reader, private IntakePlan $plan, private IntakeRecords $records) {}

    public function map(User $actor, int $id, MappingData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $batch = IntakePolicy::batch($actor, $id, true, 'review');
            $source = $batch->sources()->findOrFail($data->source);
            $ranges = $data->ranges;
            if ($data->template) {
                $template = DB::table('intake_templates')->where('company_id', $batch->company_id)->find($data->template);
                abort_unless(is_object($template), 404);
                $ranges = json_decode($template->ranges, true);
            }
            foreach ($ranges as $config) {
                abort_unless($this->records->permits($actor, $batch->company_id, $config['module']), 403);
            }
            [$rows,$config] = $this->reader->map($source, $ranges);
            $existing = array_filter($batch->rows ?? [], fn ($row) => $row['source'] !== $source->id || isset($row['effect']));
            if (count($existing) + count($rows) > 500) {
                WorkbookReader::invalid();
            }
            if ($data->template_name) {
                DB::table('intake_templates')->insert(['company_id' => $batch->company_id, 'name' => $data->template_name, 'ranges' => json_encode($config), 'created_at' => now(), 'updated_at' => now()]);
            }
            $batch->rows = array_merge($existing, $rows);
            $batch->revision++;
            $batch->save();
            Audit::record('intake.mapped', 'intake_batch', $id, ['source' => $source->id, 'version' => $batch->revision, 'mapping' => IntakePlan::hash($config)]);
        });
    }

    public function resolve(User $actor, int $id, DateResolutionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $batch = IntakePolicy::batch($actor, $id, true, 'review');
            $source = $batch->sources()->lockForUpdate()->findOrFail($data->source);
            $source->bytes();
            $details = $source->details;
            abort_unless(hash_equals($source->sha256, $data->sha256) && isset($details['conflicts'][0]) && ! isset($details['resolution']), 409);
            abort_unless(in_array($data->choice, $details['conflicts'][0]['dates'], true), 422);
            $details['resolution'] = ['actor' => $actor->id, 'choice' => $data->choice, 'reason' => $data->reason, 'at' => now()->toIso8601String()];
            $source->details = $details;
            $source->save();
            $batch->increment('revision');
            Audit::record('intake.resolved', 'intake_source', $source->id, ['batch' => $id, 'choice' => $data->choice]);
        });
    }

    public function correct(User $actor, int $id, CorrectionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $batch = IntakePolicy::batch($actor, $id, true, 'review');
            $plan = $this->plan->build($actor, $batch);
            abort_unless(hash_equals($plan['revision'], $data->revision), 409);
            $rows = $batch->rows ?? [];
            $row = $rows[$data->row] ?? null;
            abort_unless($row && ! isset($row['effect']) && ! $row['blocked'] && $this->records->permits($actor, $batch->company_id, $row['module']) && in_array($data->field, [...IntakeRecords::FIELDS[$row['module']], 'target_id', 'corporate_code'], true), 403);
            $previous = $row['fields'][$data->field] ?? null;
            $change = ['user' => $actor->id, 'field' => $data->field, 'before' => $previous, 'reason' => $data->reason, 'date' => now()->toIso8601String()];
            if ($data->source) {
                $source = $batch->sources()->findOrFail($data->source);
                abort_unless($data->fragment && str_contains($source->details['pages'][$data->page - 1]['text'] ?? '', $data->fragment), 422);
                $change += ['source' => $source->id, 'sha256' => $source->sha256, 'page' => $data->page, 'fragment' => $data->fragment];
                $row['origin'][$data->field]['support'][] = $change;
            }
            $row['changes'][] = $change;
            $row['fields'][$data->field] = $data->value;
            $rows[$data->row] = $row;
            $batch->rows = $rows;
            $batch->revision++;
            $batch->save();
            Audit::record('intake.corrected', 'intake_batch', $id, ['row' => $data->row, 'field' => $data->field]);
        });
    }

    public function execute(User $actor, int $id, SelectionData $data, bool $undo): void
    {
        DB::transaction(function () use ($actor, $id, $data, $undo) {
            $batch = IntakePolicy::batch($actor, $id, true, $undo ? 'revert' : 'apply');
            DB::table('companies')->where('id', $batch->company_id)->lockForUpdate()->first();
            $plan = $this->plan->build($actor, $batch, true);
            abort_unless(hash_equals($plan['revision'], $data->revision), 409);
            $rows = $batch->rows ?? [];
            $checked = [];
            foreach ($data->rows as $index) {
                $row = $plan['rows'][$index] ?? null;
                abort_unless($row && in_array($row['state'], $undo ? ['applied', 'conflict'] : ['create', 'update'], true), 409);
                $references = [$row['source'] => null];
                foreach ($row['origin'] as $origin) {
                    foreach ([$origin, ...($origin['related'] ?? [])] as $location) {
                        if (isset($location['source'])) {
                            $references[$location['source']] = $location['sha256'];
                        }
                        foreach ($location['support'] ?? [] as $support) {
                            $references[$support['source']] = $support['sha256'];
                        }
                    }
                }
                foreach ($references as $sourceId => $checksum) {
                    if (! isset($checked[$sourceId])) {
                        $source = $batch->sources()->findOrFail($sourceId);
                        $source->bytes();
                        $checked[$sourceId] = $source->sha256;
                    }
                    abort_if($checksum && ! hash_equals($checked[$sourceId], $checksum), 409);
                }
                if ($undo) {
                    $error = $this->reverse($actor, $batch, $row['effect']);
                    $rows[$index]['state'] = $error === null ? 'reverted' : 'conflict';
                    $rows[$index]['error'] = $error;
                } else {
                    $module = $row['module'];
                    $before = $row['target'] ? $this->snapshot($batch, $module, $row['target']) : null;
                    $record = $this->records->write($actor, $batch, $row);
                    $after = $this->snapshot($batch, $module, $record);
                    $effect = DB::table('intake_effects')->insertGetId([
                        'batch_id' => $id, 'company_id' => $batch->company_id, 'row_number' => $index, 'module' => $module, 'identity' => $row['identity'], 'signature' => $row['signature'], 'record_id' => $record,
                        'snapshot' => Crypt::encrypt(compact('before', 'after')), 'created_at' => now(),
                    ]);
                    $rows[$index] += ['effect' => $effect, 'record' => $record, 'state' => 'applied', 'before' => $row['before'], 'values' => $row['values']];
                    $rows[$index]['origin'] = $row['origin'];
                    $rows[$index]['fields'] = $row['fields'];
                }
                Audit::record($undo ? 'intake.undo' : 'intake.applied', 'intake_batch', $id, ['effect' => $rows[$index]['effect'], 'module' => $row['module'], 'record' => $rows[$index]['record'], 'state' => $rows[$index]['state']], $rows[$index]['state'] === 'conflict' ? 'conflict' : 'ok');
            }
            $batch->rows = $rows;
            $batch->revision++;
            $batch->save();
        });
    }

    /** @return array<string,mixed> */
    private function snapshot(IntakeBatch $batch, string $module, int $id): array
    {
        $record = $this->records->scoped($module, $batch->company_id)->lockForUpdate()->find($id);
        $links = match ($module) {
            'risks' => DB::table('risk_controls')->where('risk_id', $id)->orderBy('control_id')->pluck('control_id')->all(),
            'controls' => DB::table('control_editions')->where('control_id', $id)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            default => [],
        };
        $dependencies = DB::table('dependencies')->where('source', "$module:$id")->orWhere('target', "$module:$id")->orderBy('id')->pluck('id')->all();
        $references = [];
        $keys = DB::select("select c.conrelid::regclass::text as child,a.attname as field from pg_constraint c join pg_attribute a on a.attrelid=c.conrelid and a.attnum=c.conkey[1] where c.contype='f' and c.confrelid=to_regclass(?) order by 1,2", [$module]);
        foreach ($keys as $key) {
            if (in_array($key->child, ['control_editions', 'risk_controls'], true) && ($module === 'controls' && $key->child === 'control_editions' || $module === 'risks' && $key->child === 'risk_controls')) {
                continue;
            }
            $references[$key->child.'.'.$key->field] = DB::table($key->child)->where($key->field, $id)->count();
        }

        return ['record' => (array) $record] + compact('links', 'dependencies', 'references');
    }

    /** @return string|null Motivo del conflicto o null si se revirtió la fila. */
    private function reverse(User $actor, IntakeBatch $batch, int $effect): ?string
    {
        $entry = DB::table('intake_effects')->where('batch_id', $batch->id)->whereNull('undone_at')->lockForUpdate()->find($effect);
        abort_unless(is_object($entry), 409);
        $module = $entry->module;
        $id = $entry->record_id;
        $stored = Crypt::decrypt($entry->snapshot);
        if ($module === 'risks' && $stored['before'] !== null) {
            abort_unless($actor->allows('manage', 'risks', $id, $batch->company_id, 'risks.update'), 403);
        }
        $current = $this->snapshot($batch, $module, $id);
        if ($current !== $stored['after']) {
            return 'La ficha o sus vínculos cambiaron después de la incorporación.';
        }
        if ($stored['before']) {
            $error = $this->records->positionError($module, $stored['before']['record'], $current['record']);
            if ($error !== null) {
                return $error;
            }
        }
        if (DB::table('operational_events')->where(['source' => $module, 'source_id' => $id])->exists()) {
            return 'Hay eventos operativos vinculados a esta ficha.';
        }
        if ($module === 'risks' && (DB::table('committee_topics')->where(['origin_type' => 'risk', 'origin_id' => $id])->exists() || DB::table('action_origins')->where(['origin_type' => 'risk', 'origin_id' => $id])->exists())) {
            return 'El riesgo tiene temas de comité o acciones vinculadas.';
        }
        try {
            DB::transaction(function () use ($entry, $module, $id, $current, $stored) {
                $before = $stored['before'];
                if ($module === 'risks') {
                    $added = array_diff($current['links'], $before['links'] ?? []);
                    DB::table('risk_controls')->where('risk_id', $id)->whereIn('control_id', $added)->delete();
                }
                if ($module === 'controls') {
                    $added = array_diff(array_column($current['links'], 'id'), array_column($before['links'] ?? [], 'id'));
                    DB::table('control_editions')->where('control_id', $id)->whereIn('id', $added)->delete();
                }
                $target = DB::table($module)->where('id', $id);
                if (! $before) {
                    $target->delete();
                } else {
                    $target->update($before['record']);
                }
                DB::table('intake_effects')->where('id', $entry->id)->update(['undone_at' => now()]);
            });
        } catch (QueryException $error) {
            if (! str_starts_with((string) $error->getCode(), '23')) {
                throw $error;
            }

            return 'La reversión entra en conflicto con otros registros.';
        }

        return null;
    }
}
