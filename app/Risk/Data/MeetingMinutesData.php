<?php

namespace App\Risk\Data;

use App\Risk\Queries\CommitteeQuery;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Spatie\LaravelData\Data;

final class MeetingMinutesData extends Data
{
    /**
     * @param  list<int|numeric-string>  $attendees
     * @param  list<int|numeric-string>  $signers
     */
    public function __construct(
        public array $attendees,
        public array $signers,
        public string $deliberations,
    ) {}

    /** @return array<string, string|list<string|In>> */
    public static function rules(): array
    {
        $members = CommitteeQuery::activeUsers()->role('comite')->pluck('id');

        return [
            'attendees' => 'required|array|list|min:1',
            'attendees.*' => 'integer|distinct|exists:users,id',
            'signers' => 'required|array|list|min:1',
            'signers.*' => ['integer', 'distinct', Rule::in($members)],
            'deliberations' => 'required|string|max:10000',
        ];
    }
}
