<?php

namespace App\Risk\Data;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\RequiredIf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class SubstitutionData extends Data
{
    public const RESOURCES = ['risks', 'actions', 'incidents', 'audits', 'evidence'];

    /** @param list<string> $permissions */
    public function __construct(
        public bool $emergency,
        public int $holder_id,
        public int $delegate_id,
        public array $permissions,
        public string $starts_at,
        public string $ends_at,
        public ?string $deadline = null,
    ) {}

    /** @return array<string, string|list<string|In|RequiredIf>> */
    public static function rules(ValidationContext $context): array
    {
        $emergency = filter_var($context->payload['emergency'] ?? false, FILTER_VALIDATE_BOOL);

        return [
            'emergency' => 'required|boolean',
            'holder_id' => 'required|integer',
            'delegate_id' => 'required|integer|different:holder_id',
            'permissions' => 'required|array|list|min:1',
            'permissions.*' => ['distinct', Rule::in(self::RESOURCES)],
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at|after:now',
            'deadline' => [Rule::requiredIf($emergency), 'nullable', 'date', 'after:now', 'before:ends_at'],
        ];
    }
}
