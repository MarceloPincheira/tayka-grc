<?php

namespace App\Workspace\Data;

use App\Workspace\Policies\InventoryPolicy;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/** @phpstan-import-type FieldRules from InventoryRecordData */
final class InventoryEditData extends Data
{
    /** @param array<string, string|null> $fields */
    public function __construct(
        public string $type,
        public int $id,
        public ?int $company_id,
        public string $edit_version,
        public array $fields,
    ) {}

    /** @return FieldRules */
    public static function rules(ValidationContext $context): array
    {
        $type = $context->payload['type'];
        $keys = InventoryPolicy::CORRECTIONS[$type];
        $rules = $type === 'dependencias'
            ? InventoryDependencyData::rules()
            : InventoryRecordData::fields(
                $type, (int) $context->payload['company_id'], $context->payload['id'], $context->payload['current_asset'] ?? null,
            );
        $validation = [
            'edit_version' => 'required|string|size:64',
            'fields' => ['required', 'array:'.implode(',', $keys)],
        ];
        foreach ($keys as $key) {
            $rule = $rules[$key];
            $validation['fields.'.$key] = is_array($rule) ? ['sometimes', ...$rule] : 'sometimes|'.$rule;
        }

        return $validation;
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'fields.array' => 'Hay datos que no se pueden cambiar desde esta ficha.',
            'fields.name.unique' => 'Ya existe un registro con este nombre en el mismo ámbito.',
            'fields.*.required' => 'Completa los campos que quieres cambiar.',
            'fields.kind.in' => 'Selecciona un tipo de activo válido.',
        ];
    }
}
