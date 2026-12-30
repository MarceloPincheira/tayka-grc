<?php

namespace App\Assistance\Data;

use Spatie\LaravelData\Data;

final class CorrectionData extends Data
{
    public function __construct(public string $revision, public int $row, public string $field, public string $value, public string $reason, public ?int $source = null, public ?int $page = null, public ?string $fragment = null) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['revision' => 'required|string|size:64', 'row' => 'required|integer|min:0', 'field' => 'required|string|max:80', 'value' => 'required|string|max:4000', 'reason' => 'required|string|max:1000', 'source' => 'nullable|integer|min:1', 'page' => 'required_with:source|nullable|integer|min:1', 'fragment' => 'required_with:source|nullable|string|max:4000'];
    }
}
