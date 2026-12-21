<?php

namespace App\Exchange\Data;

use App\Exchange\Models\ExchangeTemplate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;

/**
 * @phpstan-type Column array{field: string, header: string}
 */
final class TemplateData extends Data
{
    public const FIELDS = [
        'corporate_code' => 'Identificador corporativo', 'local_code' => 'Código local', 'name' => 'Descripción',
        'owner_position' => 'Responsable (cargo)', 'due_on' => 'Plazo', 'progress' => 'Avance (%)',
        'origin_type' => 'Tipo de origen', 'origin_id' => 'Origen (ID)', 'effect' => 'Efecto en el riesgo',
    ];

    /** @param list<Column> $columns */
    public function __construct(public string $name, public array $columns) {}

    /**
     * Una plantilla de cuentas no se puede usar como plantilla de cargos.
     *
     * @param  list<Column>  $columns
     */
    public static function compatible(array $columns): bool
    {
        $fields = array_column($columns, 'field');

        return ! array_diff(['owner_position', 'due_on', 'name'], $fields)
            && ! array_diff($fields, array_keys(self::FIELDS));
    }

    /** @return array<string, string|list<string|In>> */
    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'columns' => 'required|array|list|min:3|max:9',
            'columns.*' => 'required|array:field,header',
            'columns.*.field' => ['required', 'string', 'distinct', Rule::in(array_keys(self::FIELDS))],
            'columns.*.header' => 'required|string|distinct:ignore_case|max:100|not_in:Motivo del rechazo',
        ];
    }

    public function check(int $company): void
    {
        if (ExchangeTemplate::forCompany($company)->where('name', $this->name)->exists()) {
            throw ValidationException::withMessages(['name' => 'Usa un nombre distinto para esta plantilla.']);
        }
        $fields = array_column($this->columns, 'field');
        if (! self::compatible($this->columns)) {
            throw ValidationException::withMessages(['columns' => 'Incluye descripción, cargo responsable y plazo.']);
        }
        if (in_array('origin_type', $fields) !== in_array('origin_id', $fields)
            || (in_array('effect', $fields) && ! in_array('origin_id', $fields))) {
            throw ValidationException::withMessages([
                'columns' => 'El vínculo requiere tipo e identificador de origen.',
            ]);
        }
    }
}
