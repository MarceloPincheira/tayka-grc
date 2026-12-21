<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;

final class DocumentTransitionData extends Data
{
    public function __construct(public string $action, public ?string $comment = null) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return ['action' => 'required|in:review,approve,observe,publish,obsolete',
            'comment' => 'required_if:action,observe|nullable|string|max:4000'];
    }
}
