<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class CampaignData extends Data
{
    /**
     * @param  list<int|numeric-string>  $areas
     * @param  list<int|numeric-string>  $positions
     * @param  list<array{prompt:string,options:list<string>,correct:int|numeric-string}>  $quiz
     */
    public function __construct(
        public int $company_id,
        public string $name,
        public int $owner_position_id,
        public string $objective,
        public string $starts_on,
        public string $due_on,
        public string $material,
        public bool $attendance_required,
        public ?int $minimum_score = null,
        public array $areas = [],
        public array $positions = [],
        public ?string $video_url = null,
        public ?UploadedFile $presentation = null,
        public array $quiz = [],
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'required|integer|between:1,2147483647',
            'name' => 'required|string|max:255',
            'owner_position_id' => 'required|integer|between:1,2147483647',
            'objective' => 'required|string|max:4000',
            'starts_on' => 'required|date_format:Y-m-d',
            'due_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            ...MaterialData::contentRules(),
            'attendance_required' => 'required|boolean',
            'minimum_score' => 'nullable|integer|between:0,100|required_if:attendance_required,false,0',
            'areas' => 'sometimes|array|list|max:250',
            'areas.*' => 'required|integer|between:1,2147483647|distinct',
            'positions' => 'sometimes|array|list|max:250',
            'positions.*' => 'required|integer|between:1,2147483647|distinct',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
