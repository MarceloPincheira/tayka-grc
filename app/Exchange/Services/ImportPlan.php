<?php

namespace App\Exchange\Services;

use App\Exchange\Data\TemplateData;
use App\Exchange\Models\Batch;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Policies\RiskPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * @phpstan-type PlannedRow array{
 *     number: int, fields: array<string, string>, choice?: string, done?: int,
 *     key: string, before: array<string, int|string|null>|null, choices: array<string, string>, error: ?string
 * }
 */
final class ImportPlan
{
    public const VALUES = ['name', 'owner_position', 'due_on', 'progress'];

    public function __construct(private RiskPolicy $risk) {}

    public static function corporate(object $action): string
    {
        return $action->corporate_code ?? 'TAYKA-'.$action->id;
    }

    /**
     * Agrupa por identidad corporativa. Una coincidencia débil requiere una elección explícita.
     *
     * @return array{rows: list<PlannedRow>, revision: string}
     */
    public function build(User $actor, Batch $batch, bool $lock = false): array
    {
        $company = $batch->company_id;
        $actions = DB::table('actions')->where('company_id', $company)->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['id', 'name', 'corporate_code', 'owner_position_id', 'due_on', 'progress'])->keyBy('id');
        $positions = Position::query()->orderBy('id')->when($lock, fn ($query) => $query->sharedLock())->pluck('name', 'id')->all();
        $byName = array_flip($positions);
        $codes = [];
        $names = [];
        $locals = [];
        $targets = [];
        foreach ($actions as $action) {
            $key = 'id:'.$action->id;
            $codes[self::corporate($action)] = $key;
            $names[mb_strtolower($action->name)][$key] = "#$action->id · $action->name";
            $targets[$key] = $action;
        }
        $existingCodes = DB::table('exchange_local_codes')->whereIn('action_id', $actions->keys())->get();
        foreach ($existingCodes as $code) {
            $locals[$code->code]['id:'.$code->action_id] = '#'.$code->action_id.' · '.$actions[$code->action_id]->name;
        }

        $rows = [];
        $groups = [];
        $errors = [];
        $reserved = DB::table('actions')->where('company_id', '!=', $company)
            ->whereIn('corporate_code', array_column(array_column($batch->rows, 'fields'), 'corporate_code'))
            ->pluck('corporate_code')->all();

        // Registrar primero las coincidencias fuertes aunque aparezcan más abajo en la hoja.
        foreach ($batch->rows as $row) {
            $fields = $row['fields'];
            $corporate = $fields['corporate_code'] ?? '';
            if ($corporate !== '' && ! isset($row['done'])) {
                $key = $codes[$corporate] ??= 'row:'.$row['number'];
                if (! isset($targets[$key])) {
                    $names[mb_strtolower($fields['name'])][$key] = 'Fila '.$row['number'].' · '.$fields['name'];
                    if (($fields['local_code'] ?? '') !== '') {
                        $locals[$fields['local_code']][$key] = 'Fila '.$row['number'].' · '.$fields['name'];
                    }
                }
            }
        }
        foreach ($batch->rows as $row) {
            $number = $row['number'];
            $fields = $row['fields'];
            $corporate = $fields['corporate_code'] ?? '';
            $local = $fields['local_code'] ?? '';
            $name = mb_strtolower($fields['name']);
            $choices = [];
            $error = null;
            $key = 'row:'.$number;
            // La carga puede sobrevivir al permiso sobre su origen. Omitirlo también
            // en filas procesadas y rechazadas, aun si otra validación falla antes.
            if (($fields['origin_type'] ?? '') !== '' && ($fields['origin_id'] ?? '') !== ''
                && ! $this->risk->origin($actor, $fields['origin_type'], (int) $fields['origin_id'], $company)) {
                $error = 'El origen no está disponible en el alcance autorizado. Revisa el vínculo antes de recargar.';
                foreach (['origin_type', 'origin_id', 'effect'] as $attribute) {
                    if (array_key_exists($attribute, $row['fields'])) {
                        $row['fields'][$attribute] = '';
                    }
                }
            }
            if (isset($row['done'])) {
                $rows[] = $row + ['key' => $key, 'before' => null, 'choices' => [], 'error' => null];

                continue;
            }
            if ($corporate !== '') {
                $key = $codes[$corporate];
                if (in_array($corporate, $reserved, true) || (! isset($targets[$key]) && preg_match('/^TAYKA-[1-9]\d*$/', $corporate) === 1)) {
                    $error = 'Usa un identificador corporativo válido para esta empresa.';
                }
            } else {
                $matches = ($locals[$local] ?? []) + ($names[$name] ?? []);
                if ($matches) {
                    $choices = ['separate' => 'Mantener como acción distinta'] + $matches;
                    $choice = $row['choice'] ?? '';
                    if (! isset($choices[$choice])) {
                        $error = 'Confirma si la coincidencia de código local o descripción corresponde a la misma acción.';
                    } elseif ($choice !== 'separate') {
                        $key = $choice;
                    }
                }
                if (! $error) {
                    $names[$name][$key] ??= "Fila $number · ".$fields['name'];
                    if ($local !== '') {
                        $locals[$local][$key] ??= "Fila $number · ".$fields['name'];
                    }
                }
            }
            $target = $targets[$key] ?? null;
            $before = $target ? array_intersect_key((array) $target, array_flip(self::VALUES)) : null;
            if ($target) {
                $before['owner_position'] = $positions[$target->owner_position_id] ?? '';
            }
            $error ??= $this->invalid($fields, $byName);
            $values = array_intersect_key($fields, array_flip(self::VALUES));
            if (($values['progress'] ?? '') === '') {
                $values['progress'] = $target->progress ?? 0;
            }
            $values['progress'] = (int) $values['progress'];
            if (! $error && isset($groups[$key]) && $groups[$key] !== $values) {
                $error = 'Unifica descripción, responsable, plazo y avance entre las filas de la misma acción.';
            }
            if ($error) {
                $errors[$key] = $error;
            } else {
                $groups[$key] = $values;
            }
            $rows[] = $row + compact('key', 'before', 'choices', 'error');
        }
        foreach ($rows as &$row) {
            if (! isset($row['done'])) {
                $row['error'] ??= $errors[$row['key']] ?? null;
            }
        }
        unset($row);

        // El mismo nombre podría pasar a designar otro cargo después de la previsualización.
        $used = array_column(array_column($rows, 'fields'), 'owner_position');
        $resolved = array_intersect_key($byName, array_flip($used));

        return ['rows' => $rows, 'revision' => hash('sha256', json_encode([$rows, $resolved], JSON_THROW_ON_ERROR))];
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, int>  $positions
     */
    private function invalid(array $fields, array $positions): ?string
    {
        $check = Validator::make($fields, [
            'corporate_code' => 'sometimes|string|max:100',
            'local_code' => 'sometimes|string|max:100',
            'name' => 'required|string|max:255',
            'owner_position' => 'required|string|max:255',
            'due_on' => 'required|date_format:Y-m-d',
            'progress' => 'sometimes|integer|between:0,100',
            'origin_type' => 'required_with:origin_id,effect|in:risk,incident,finding,topic',
            'origin_id' => 'required_with:origin_type|integer|min:1',
            'effect' => 'sometimes|string|max:1000',
        ], [
            'required' => 'Falta :attribute.',
            'required_with' => 'Completa el tipo y el identificador de origen.',
            'integer' => 'Usa un número entero en :attribute.',
            'date_format' => 'Indica el plazo como AAAA-MM-DD.',
            'max' => 'Revisa la extensión de :attribute.',
            'min' => 'Indica un valor positivo en :attribute.',
            'between' => 'El avance debe estar entre 0 y 100.',
            'in' => 'Los tipos de origen admitidos son risk, incident, finding y topic.',
        ], TemplateData::FIELDS);
        if ($check->fails()) {
            return $check->errors()->first();
        }
        if (! isset($positions[$fields['owner_position']])) {
            return 'Escribe el nombre exacto de un cargo del catálogo de Organización.';
        }
        if (($fields['effect'] ?? '') !== '' && ($fields['origin_type'] ?? '') !== 'risk') {
            return 'El efecto solo puede informarse para un riesgo.';
        }

        return null;
    }
}
