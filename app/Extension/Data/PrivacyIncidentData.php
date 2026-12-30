<?php

namespace App\Extension\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class PrivacyIncidentData extends Data
{
    /**
     * @param  list<int|numeric-string>  $activities
     * @param  list<string>  $categories
     */
    public function __construct(
        public array $activities,
        public array $categories,
        public int $incident_id,
        public string $impact,
        public string $measures,
        public string $notification,
        public string $reason,
        public UploadedFile $evidence,
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'activities' => 'required|array|list|min:1|max:100',
            'activities.*' => 'required|integer|between:1,2147483647|distinct',
            'categories' => 'required|array|list|min:1|max:100',
            'categories.*' => 'required|string|distinct|max:255',
            'incident_id' => 'required|integer|between:1,2147483647',
            'impact' => 'required|string|max:4000',
            'measures' => 'required|string|max:4000',
            'notification' => 'required|string|in:notificar,no notificar,pendiente',
            'reason' => 'required|string|max:4000',
            'evidence' => 'required|file|mimes:txt,pdf,png,jpg,jpeg|max:3072',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
