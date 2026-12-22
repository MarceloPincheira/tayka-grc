<?php

namespace App\Assistance\Data;

use Spatie\LaravelData\Data;

final class MappingData extends Data
{
    /** @param list<array<string,mixed>> $ranges */
    public function __construct(public int $source, public array $ranges = [], public ?int $template = null, public ?string $template_name = null) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['source' => 'required|integer|min:1', 'ranges' => 'required_without:template|array|list|max:12',
            'ranges.*' => 'array:module,sheet,header,columns,range', 'ranges.*.columns' => 'required|array|max:20', 'ranges.*.columns.*' => 'required|string|max:80',
            'ranges.*.module' => 'required|string', 'ranges.*.range' => 'required|string', 'ranges.*.sheet' => 'required|string', 'ranges.*.header' => 'required|integer|min:1',
            'template' => 'nullable|integer|min:1', 'template_name' => 'nullable|string|max:120'];
    }
}
