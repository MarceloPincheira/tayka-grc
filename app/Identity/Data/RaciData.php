<?php

namespace App\Identity\Data;

use App\Identity\Services\RaciDistribution;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class RaciData extends Data
{
    public const TYPES = ['assets', 'processes', 'suppliers', 'clients'];

    /**
     * @param  list<int>|null  $consulted_position_ids
     * @param  list<int>|null  $informed_position_ids
     * @param  list<int>|null  $excluded_position_ids
     */
    public function __construct(
        public string $type,
        public string $activity,
        public int $resource_id,
        public int $responsible_position_id,
        public int $accountable_position_id,
        public ?int $consulted_position_id = null,
        public ?int $informed_position_id = null,
        public ?int $previous_id = null,
        public bool $inform_all_others = false,
        public ?array $consulted_position_ids = null,
        public ?array $informed_position_ids = null,
        public ?array $excluded_position_ids = null,
    ) {}

    /** @return array<string, string|list<string|In>> */
    public static function rules(ValidationContext $context): array
    {
        $common = [
            'type' => ['required', 'string', Rule::in(self::TYPES)],
            'activity' => 'required|string|max:255',
            'previous_id' => 'nullable|integer|min:1',
            'resource_id' => 'required|integer|min:1',
            'responsible_id' => 'missing',
            'responsible_position_id' => 'required|integer|exists:positions,id',
            'accountable_id' => 'missing',
            'accountable_position_id' => 'required|integer|exists:positions,id',
            'consulted_id' => 'missing',
            'informed_id' => 'missing',
            'informed_snapshot' => 'missing',
        ];
        if (array_intersect(RaciDistribution::FIELDS, array_keys($context->payload))) {
            $rules = RaciDistribution::rules();
            $rules['consulted_position_ids'] .= '|min:1';

            return $common + $rules + [
                'consulted_position_id' => 'missing',
                'informed_position_id' => 'missing',
                'inform_all_others' => 'required|boolean',
            ];
        }

        return $common + [
            'consulted_position_id' => 'required|integer|exists:positions,id',
            'inform_all_others' => 'sometimes|boolean',
            'informed_position_id' => 'present|nullable|required_unless:inform_all_others,true|prohibited_if:inform_all_others,true|integer|exists:positions,id',
        ];
    }

    /** @return array{consulted_position_ids:list<int>, informed_position_ids:list<int>, excluded_position_ids:list<int>} */
    public function distribution(): array
    {
        if ($this->consulted_position_ids !== null) {
            return RaciDistribution::normalize($this->only(...RaciDistribution::FIELDS)->toArray());
        }

        return [
            'consulted_position_ids' => $this->consulted_position_id === null ? [] : [$this->consulted_position_id],
            'informed_position_ids' => $this->informed_position_id === null ? [] : [$this->informed_position_id],
            'excluded_position_ids' => [],
        ];
    }
}
