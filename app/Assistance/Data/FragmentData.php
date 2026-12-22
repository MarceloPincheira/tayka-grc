<?php

namespace App\Assistance\Data;

use Spatie\LaravelData\Data;

final class FragmentData extends Data
{
    public function __construct(public int $connection, public string $type, public int $id, public string $revision, public string $fragment) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['connection' => 'required|integer|min:1', 'type' => 'required|in:source,revision,decision,corte,document,evidence,answer,training', 'id' => 'required|integer|min:1', 'revision' => 'required|string|size:64', 'fragment' => 'required|string|max:4000', 'accept' => 'accepted'];
    }
}
