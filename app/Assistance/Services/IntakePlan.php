<?php

namespace App\Assistance\Services;

use App\Assistance\Models\IntakeBatch;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class IntakePlan
{
    private const CORPORATE = ['clients', 'suppliers'];

    public function __construct(private IntakeRecords $records) {}

    public static function hash(mixed $data): string
    {
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    /**
     * Un código corporativo identifica el mismo proveedor o cliente en todo el grupo.
     * El ámbito ajeno solo participa en la comparación y no se devuelve en la vista.
     *
     * @return array<string,object>
     */
    private function corporateMatches(User $actor, IntakeBatch $batch, bool $lock): array
    {
        if (! $actor->allows('manage', 'inventory')) {
            return [];
        }
        $keys = [];
        foreach ($batch->rows ?? [] as $row) {
            $code = trim($row['fields']['corporate_code'] ?? '');
            if ($code !== '' && in_array($row['module'], self::CORPORATE, true)) {
                $keys[] = self::hash(['code', $code]);
            }
        }
        if (! $keys) {
            return [];
        }
        if ($lock) {
            // Dos empresas pueden confirmar el mismo código simultáneamente.
            // El bloqueo vive solo durante la transacción de confirmación.
            DB::selectOne("select pg_advisory_xact_lock(hashtext('intake_corporate_identity'))");
        }

        return DB::table('intake_effects')->whereIn('module', self::CORPORATE)
            ->whereIn('identity', $keys)->where('company_id', '!=', $batch->company_id)
            ->whereNull('undone_at')->orderBy('id')
            ->get(['module', 'identity', 'signature', 'record_id'])
            ->keyBy(fn ($entry) => $entry->module.$entry->identity)->all();
    }

    /** @return array<string,mixed> */
    public function build(User $actor, IntakeBatch $batch, bool $lock = false): array
    {
        $rows = [];
        $groups = [];
        $weak = [];
        $versions = [];
        $company = $batch->company_id;
        $corporate = $this->corporateMatches($actor, $batch, $lock);
        $effects = DB::table('intake_effects')->where('company_id', $company)->whereNull('undone_at')->orderBy('id')->get(['module', 'identity', 'signature', 'record_id']);
        $byKey = $effects->keyBy(fn ($entry) => $entry->module.$entry->identity);
        $byData = $effects->keyBy(fn ($entry) => $entry->module.$entry->signature);
        foreach ($batch->rows ?? [] as $index => $row) {
            $module = $row['module'];
            if (! $this->records->permits($actor, $company, $module)) {
                $rows[] = ['state' => 'restricted', 'error' => 'Sin permiso vigente', 'module' => $module, 'fields' => [], 'origin' => []];

                continue;
            }
            $state = $row['state'] ?? 'create';
            if (in_array($state, ['applied', 'reverted', 'conflict'], true)) {
                $rows[] = $row + ['error' => null];

                continue;
            }
            $input = $row['fields'];
            $values = $this->records->normalize($module, $input);
            $signature = self::hash($values);
            $code = trim($input['corporate_code'] ?? '');
            $identity = self::hash($code !== '' ? ['code', $code] : ['data', $signature]);
            $explicit = $input['target_id'] ?? '';
            $previous = $byKey->get($module.$identity) ?? ($code === '' ? $byData->get($module.$signature) : null);
            $target = $explicit !== '' ? (int) $explicit : $previous?->record_id;
            $query = $this->records->scoped($module, $company);
            $record = $target ? (clone $query)->when($lock, fn ($q) => $q->lockForUpdate())->find($target) : null;
            $before = $record ? Arr::only((array) $record, IntakeRecords::FIELDS[$module]) : [];
            $error = $row['blocked'] ? 'Fórmula o celda con error. Corrige el libro y vuelve a cargarlo.' : null;
            $choices = [];
            $versions[$index] = $record ? self::hash($record) : null;
            $shared = $corporate[$module.$identity] ?? null;
            if ($shared && $target !== $shared->record_id) {
                if (! $target && ! $error && $shared->signature === $signature) {
                    $state = 'omitted';
                } else {
                    $error ??= 'Código corporativo en uso. Coteja la identidad en el catálogo y selecciona su destino.';
                }
            }
            if ($previous && $target !== $previous->record_id && $code !== '') {
                $error ??= 'El código corporativo identifica otro registro. Revisa el destino.';
            }
            if ($target && ! $record || $explicit !== '' && ! preg_match('/^[1-9]\d*$/D', $explicit)) {
                $error ??= 'Destino fuera del alcance.';
            }
            if (! $target && ! $shared && isset($values['name'])) {
                $choices = (clone $query)->whereRaw('lower(name)=lower(?)', [$values['name']])->limit(20)->get(['id', 'name'])->all();
                if ($choices && $explicit === '' && $code === '') {
                    $error ??= 'Coincidencia débil. Indica un destino o una identidad corporativa distinta.';
                }
                if ($code === '' || in_array($module, ['assets', 'processes', 'suppliers', 'clients', 'positions'], true)) {
                    $weak[$module][mb_strtolower($values['name'])][] = $index;
                }
            }
            if ($module === 'controls' && isset($values['code'])) {
                $catalog = (clone $query)->where('code', $values['code'])->first();
                if ($catalog) {
                    if ($target && $target !== $catalog->id) {
                        $error ??= 'El código identifica otro control.';
                    }
                    $target = $catalog->id;
                    $before = (array) $catalog;
                    $edition = DB::table('control_editions')->where('control_id', $catalog->id)->where('edition', $values['edition'] ?? '')->first();
                    if ($edition) {
                        $before += Arr::only((array) $edition, ['framework', 'edition', 'guidance']);
                    }
                    if ($catalog->name !== ($values['name'] ?? '') || ($edition && array_diff_assoc($values, $before))) {
                        $error ??= 'Contradicción con el catálogo de medidas.';
                    }
                }
            }
            if ($module === 'risks' && $record) {
                $before['controls'] = DB::table('risk_controls')->where('risk_id', $target)
                    ->orderBy('control_id')->pluck('control_id')
                    ->filter(fn ($id) => $actor->allows('view', 'control', $id, $company))
                    ->values()->all();
            }
            if ($state !== 'omitted') {
                $error ??= $this->records->error($actor, $company, $module, $values, $record);
            }
            if ($target) {
                $state = 'update';
                $diff = array_filter($values, fn ($v, $field) => $field === 'controls' ? array_diff($v, $before[$field] ?? []) !== [] : ($before[$field] ?? null) !== $v, ARRAY_FILTER_USE_BOTH);
                if (! $diff && ! $error) {
                    $state = 'omitted';
                }
                if ($previous && $previous->record_id === $target && $previous->signature === $signature && ! $error) {
                    $state = 'omitted';
                }
            }
            if ($error) {
                $state = 'pending';
            }
            $key = $module.($target ? '#'.$target : $identity);
            if (! $error) {
                $groups[$key][] = $index;
            }
            $rows[] = $row + compact('state', 'values', 'before', 'error', 'choices', 'target', 'identity', 'signature');
        }
        foreach ($weak as $names) {
            foreach ($names as $indexes) {
                $identities = array_map(fn ($i) => $rows[$i]['identity'], $indexes);
                if (count(array_unique($identities)) < 2) {
                    continue;
                }
                $lines = implode(', ', array_map(fn ($i) => $i + 1, $indexes));
                foreach ($indexes as $i) {
                    $rows[$i]['state'] = 'pending';
                    $rows[$i]['error'] ??= "Coincidencia de nombre en las entradas $lines. Concilia los datos o identifica cada registro por separado.";
                }
            }
        }
        foreach ($groups as $indexes) {
            if (count($indexes) < 2 || $rows[$indexes[0]]['state'] === 'pending') {
                continue;
            }
            $first = $indexes[0];
            $conflict = false;
            $controls = [];
            foreach ($indexes as $i) {
                $conflict = $conflict || Arr::except($rows[$first]['values'], ['controls']) !== Arr::except($rows[$i]['values'], ['controls']);
                $controls = array_merge($controls, $rows[$i]['values']['controls'] ?? []);
            }
            foreach ($indexes as $i) {
                if ($conflict) {
                    $rows[$i]['error'] = 'Identidad compartida con diferencias. Concilia los valores de las filas '.implode(', ', array_map(fn ($n) => $n + 1, $indexes)).'.';
                    $rows[$i]['state'] = 'pending';
                } elseif ($i !== $first) {
                    $rows[$i]['state'] = 'omitted';
                    $rows[$i]['duplicate_of'] = $first;
                    foreach ($rows[$i]['origin'] as $field => $origin) {
                        $rows[$first]['origin'][$field]['related'][] = $origin;
                        $rows[$first]['fields'][$field] ??= $rows[$i]['fields'][$field];
                    }
                }
            }
            if (! $conflict && $controls) {
                $rows[$first]['values']['controls'] = array_values(array_unique($controls));
                $rows[$first]['signature'] = self::hash($rows[$first]['values']);
                if ($rows[$first]['state'] === 'omitted' && array_diff($controls, $rows[$first]['before']['controls'] ?? [])) {
                    $rows[$first]['state'] = 'update';
                }
            }
        }
        $totals = array_count_values(array_column($rows, 'state'));
        $revision = self::hash([$batch->id, $batch->revision, $versions, $rows]);

        return compact('rows', 'totals', 'revision');
    }
}
