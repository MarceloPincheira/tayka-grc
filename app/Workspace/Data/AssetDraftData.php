<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class AssetDraftData extends Data
{
    /** @param array<string,string|null> $fields */
    public function __construct(public string $version, public array $fields) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['version' => 'required|string|size:64', 'fields' => 'required|array:name,kind,sensitivity,criticality', 'fields.*' => 'nullable|string|max:180'];
    }
}
