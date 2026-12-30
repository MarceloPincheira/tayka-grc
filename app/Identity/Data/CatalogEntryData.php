<?php

namespace App\Identity\Data;

use App\Identity\Models\CatalogEntry;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

final class CatalogEntryData extends Data
{
    /** @param list<int|numeric-string>|Optional $function_ids */
    public function __construct(
        public string $type,
        public string $name,
        public string|Optional|null $description,
        public ?int $id = null,
        public ?int $revision = null,
        public array|Optional $function_ids = new Optional,
        public string|Optional|null $duties = new Optional,
    ) {}

    /** @return array<string, string|list<string|In>> */
    public static function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(CatalogEntry::TYPES)],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:4000',
            'duties' => 'sometimes|missing_unless:type,positions|nullable|string|max:12000',
            'function_ids' => 'sometimes|missing_unless:type,positions|array|list',
            'function_ids.*' => 'required|integer|min:1|distinct',
            'id' => 'nullable|integer|min:1',
            'revision' => 'required_with:id|numeric|integer|min:1',
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'name.required' => 'Escribe un nombre.',
            'name.string' => 'El nombre debe ser texto.',
            'name.max' => 'El nombre admite hasta :max caracteres.',
            'description.string' => 'La descripción debe ser texto.',
            'description.max' => 'La descripción admite hasta :max caracteres.',
            'duties.missing_unless' => 'Solo puedes definir las funciones de un cargo.',
            'duties.string' => 'Escribe las funciones del cargo como texto.',
            'duties.max' => 'Las funciones del cargo admiten hasta :max caracteres.',
            'function_ids.*' => 'Elige funciones válidas, sin repetirlas.',
            'revision.*' => 'Se necesita una revisión válida del registro.',
        ];
    }
}
