<?php

namespace App\Risk\Data;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class CommitteeProposalData extends Data
{
    private const TABLES = [
        'risk' => 'risks',
        'finding' => 'findings',
        'control' => 'controls',
        'action' => 'actions',
    ];

    public function __construct(
        public string $title,
        public string $origin_type,
        public int $origin_id,
    ) {}

    /** @return array<string, string|list<string|In>> */
    public static function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'origin_type' => ['required', Rule::in(array_keys(self::TABLES))],
            'origin_id' => 'required|integer',
        ];
    }

    public function table(): string
    {
        return self::TABLES[$this->origin_type];
    }
}
