<?php

namespace App\Assistance\Data;

use Spatie\LaravelData\Data;

final class ProposalData extends Data
{
    public function __construct(public string $action, public string $revision, public ?string $name = null, public ?int $owner_position_id = null, public ?string $text = null) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['action' => 'required|in:confirm,discard,edit', 'revision' => 'required|string|max:64', 'name' => 'sometimes|required|string|max:180', 'owner_position_id' => 'sometimes|required|integer|min:1', 'text' => 'sometimes|required|string|max:12000'];
    }
}
