<?php

namespace App\Workspace\Data;

use App\Identity\Services\RaciDistribution;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/** @phpstan-import-type Distribution from RaciDistribution */
final class InventoryRaciData extends Data
{
    public const TYPES = ['assets', 'processes', 'suppliers'];

    public const EXTRA_FIELDS = ['consulted_position_id', 'informed_position_id'];

    /**
     * @param  list<int|numeric-string>|Optional  $consulted_position_ids
     * @param  list<int|numeric-string>|Optional  $informed_position_ids
     * @param  list<int|numeric-string>|Optional  $excluded_position_ids
     * @param  list<int|numeric-string>|Optional  $previous_consulted_position_ids
     * @param  list<int|numeric-string>|Optional  $previous_informed_position_ids
     * @param  list<int|numeric-string>|Optional  $previous_excluded_position_ids
     */
    public function __construct(
        public string $type,
        public ?int $owner_position_id,
        public ?int $custodian_position_id,
        public ?int $previous_owner_position_id,
        public ?int $previous_custodian_position_id,
        public int|Optional|null $consulted_position_id = new Optional,
        public int|Optional|null $informed_position_id = new Optional,
        public int|Optional|null $previous_consulted_position_id = new Optional,
        public int|Optional|null $previous_informed_position_id = new Optional,
        public bool|Optional $inform_all_others = new Optional,
        public bool|Optional $previous_inform_all_others = new Optional,
        public array|Optional $consulted_position_ids = new Optional,
        public array|Optional $informed_position_ids = new Optional,
        public array|Optional $excluded_position_ids = new Optional,
        public array|Optional $previous_consulted_position_ids = new Optional,
        public array|Optional $previous_informed_position_ids = new Optional,
        public array|Optional $previous_excluded_position_ids = new Optional,
    ) {}

    /** @return array<string, string> */
    public static function rules(ValidationContext $context): array
    {
        $type = $context->payload['type'];
        $optional = 'present|nullable|integer|min:1';
        $required = 'required|integer|min:1';

        $rules = [
            'type' => 'required|in:'.implode(',', self::TYPES),
            'owner_position_id' => ($type === 'suppliers' ? $optional : $required).'|exists:positions,id',
            'custodian_position_id' => ($type === 'assets' ? $required : $optional).'|exists:positions,id',
            'previous_owner_position_id' => $optional,
            'previous_custodian_position_id' => $optional,
        ];
        foreach (RaciDistribution::FIELDS as $field) {
            if (array_key_exists($field, $context->payload) || array_key_exists('previous_'.$field, $context->payload)) {
                return $rules + RaciDistribution::rules() + RaciDistribution::rules('previous_') + [
                    'inform_all_others' => 'required|boolean',
                    'previous_inform_all_others' => 'required|boolean',
                    'consulted_position_id' => 'missing',
                    'informed_position_id' => 'missing',
                    'previous_consulted_position_id' => 'missing',
                    'previous_informed_position_id' => 'missing',
                ];
            }
        }

        foreach (self::EXTRA_FIELDS as $field) {
            $previous = 'previous_'.$field;
            if (array_key_exists($field, $context->payload) || array_key_exists($previous, $context->payload)) {
                $rules[$field] = $optional.'|exists:positions,id';
                $rules[$previous] = $optional;
            }
        }

        if (array_key_exists('inform_all_others', $context->payload) || array_key_exists('previous_inform_all_others', $context->payload)) {
            $rules['inform_all_others'] = 'required|boolean';
            $rules['previous_inform_all_others'] = 'required|boolean';
            $rules['informed_position_id'] = $optional.'|exists:positions,id';
            $rules['previous_informed_position_id'] = $optional;
        }

        return $rules;
    }

    /**
     * Comparar las listas completas bajo el bloqueo de la ficha, incluso cuando
     * solo cambian los cargos adicionales o las excepciones.
     *
     * @return array{before:Distribution, after:Distribution}|null
     */
    public function distributionChange(object $record): ?array
    {
        if ($this->consulted_position_ids instanceof Optional) {
            if ($this->consulted_position_id instanceof Optional && $this->informed_position_id instanceof Optional) {
                return null;
            }
            $current = RaciDistribution::read($this->type, $record);
            if (count($current['consulted_position_ids']) > 1 || count($current['informed_position_ids']) > 1 || $current['excluded_position_ids']) {
                throw ValidationException::withMessages(['previous_informed_position_id' => 'La ficha contiene varias asignaciones o excepciones. Actualiza la matriz antes de editarla.']);
            }

            return null;
        }

        $before = RaciDistribution::read($this->type, $record);
        $previous = [];
        foreach (RaciDistribution::FIELDS as $field) {
            $previous[$field] = $this->{'previous_'.$field};
        }
        foreach (RaciDistribution::normalize($previous) as $field => $ids) {
            if ($before[$field] !== $ids) {
                throw ValidationException::withMessages(['previous_'.$field => 'La distribución cambió. Actualiza la matriz antes de guardar.']);
            }
        }
        $after = RaciDistribution::normalize($this->toArray());
        RaciDistribution::validate($after, $this->inform_all_others === true, $this->custodian_position_id, $this->owner_position_id);

        return $before === $after ? null : ['before' => $before, 'after' => $after];
    }

    /** @return array{inform_all_others?: bool} */
    public function informationRuleChange(object $record): array
    {
        // Las versiones anteriores del editor desconocen la regla general.
        if ($this->inform_all_others instanceof Optional && $this->informed_position_id instanceof Optional) {
            return [];
        }
        $previous = $this->previous_inform_all_others instanceof Optional ? false : $this->previous_inform_all_others;
        if ($previous !== $record->inform_all_others) {
            throw ValidationException::withMessages(['previous_inform_all_others' => 'Cambió a quién se informa. Actualiza la matriz antes de guardar.']);
        }
        if ($this->inform_all_others instanceof Optional) {
            return [];
        }
        if ($this->inform_all_others && is_int($this->informed_position_id)) {
            throw ValidationException::withMessages(['informed_position_id' => 'Elige un cargo concreto o todos los demás cargos.']);
        }

        return $this->inform_all_others === $previous ? [] : ['inform_all_others' => $this->inform_all_others];
    }

    /** @return list<InventoryReassignmentData> */
    public function changes(object $record): array
    {
        $changes = [];
        foreach (['owner_position_id', 'custodian_position_id', ...self::EXTRA_FIELDS] as $field) {
            if ($this->{$field} instanceof Optional) {
                continue;
            }
            $previous = 'previous_'.$field;
            if ($record->{$field} !== $this->{$previous}) {
                throw ValidationException::withMessages([$previous => 'Los cargos de la ficha cambiaron. Actualiza la matriz antes de volver a intentarlo.']);
            }
            if ($record->{$field} !== $this->{$field}) {
                $changes[] = new InventoryReassignmentData($field, $record->{$field}, $this->{$field});
            }
        }

        return $changes;
    }
}
