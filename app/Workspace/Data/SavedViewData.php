<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class SavedViewData extends Data
{
    /** @param array<string,mixed> $options */
    public function __construct(public string $name, public string $module, public array $options, public ?int $id = null) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'id' => 'nullable|integer|min:1', 'name' => 'required|string|max:60',
            'module' => 'required|in:assets,processes,services,contracts,integrations',
            'options' => 'required|array:company,search,sort,detail',
            'options.company' => 'nullable|integer|min:1',
            'options.search' => 'nullable|string|max:150',
            'options.sort' => 'nullable|in:asc,desc,company:asc,company:desc,contact:asc,contact:desc,dimension:asc,dimension:desc,actions:asc,actions:desc',
            'options.detail' => 'required|boolean',
        ];
    }
}
