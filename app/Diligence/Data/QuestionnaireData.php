<?php

namespace App\Diligence\Data;

use Spatie\LaravelData\Data;

final class QuestionnaireData extends Data
{
    public function __construct(
        public string $title,
        public int $company_id,
        public string $direction,
        public string $recipient,
        public string $scope,
        public string $period_from,
        public string $period_until,
        public ?int $previous_id = null,
        public ?string $questions = null,
        public ?int $package_id = null,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'company_id' => 'required|integer|min:1',
            'direction' => 'required|in:recibido,solicitado',
            'recipient' => 'required|string|max:255',
            'scope' => 'required|string|max:255',
            'period_from' => 'required|date_format:Y-m-d',
            'period_until' => 'required|date_format:Y-m-d|after_or_equal:period_from',
            'previous_id' => 'nullable|required_with:package_id|integer|min:1',
            'questions' => 'nullable|prohibits:package_id|required_without:previous_id|string|max:100000',
            'package_id' => 'nullable|integer|min:1',
        ];
    }
}
