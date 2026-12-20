<?php

namespace App\Exchange;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;

final class TemplateData extends Data
{
    public const FIELDS = [
        'corporate_code' => 'Identificador corporativo', 'local_code' => 'Código local', 'name' => 'Descripción',
        'owner_id' => 'Responsable (ID)', 'due_on' => 'Plazo', 'progress' => 'Avance (%)',
        'origin_type' => 'Tipo de origen', 'origin_id' => 'Origen (ID)', 'effect' => 'Efecto en el riesgo',
    ];

    public function __construct(public string $name, public array $columns) {}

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
        if (DB::table('exchange_templates')->where(['company_id' => $company, 'name' => $this->name])->exists()) {
            throw ValidationException::withMessages(['name' => 'Usa un nombre distinto para esta plantilla.']);
        }
        $fields = array_column($this->columns, 'field');
        if (array_diff(['owner_id', 'due_on', 'name'], $fields)) {
            throw ValidationException::withMessages(['columns' => 'Incluye descripción, responsable y plazo.']);
        }
        if (in_array('origin_type', $fields) !== in_array('origin_id', $fields)
            || (in_array('effect', $fields) && ! in_array('origin_id', $fields))) {
            throw ValidationException::withMessages(['columns' => 'El vínculo requiere tipo e identificador de origen.']);
        }
    }
}
