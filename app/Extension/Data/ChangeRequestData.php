<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class ChangeRequestData extends Data
{
    /**
     * @param  list<int|numeric-string>  $processes
     * @param  list<int|numeric-string>  $services
     * @param  list<int|numeric-string>  $assets
     * @param  list<int|numeric-string>  $controls
     * @param  list<int|numeric-string>  $people
     * @param  list<array<string,mixed>>  $execution
     * @param  list<array<string,mixed>>  $rollback
     */
    public function __construct(
        public int $company_id,
        public string $name,
        public int $owner_position_id,
        public string $kind,
        public string $reason,
        public string $scope,
        public string $objective,
        public string $risks,
        public string $impacts,
        public string $measures,
        public string $criteria,
        public array $execution,
        public array $rollback,
        public int $required_approvals,
        public ?int $version = null,
        public array $processes = [],
        public array $services = [],
        public array $assets = [],
        public array $controls = [],
        public array $people = [],
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'required|integer|between:1,2147483647',
            'name' => 'required|string|max:255',
            'owner_position_id' => 'required|integer|between:1,2147483647',
            'version' => 'nullable|integer|between:1,2147483647',
            'kind' => 'required|string|in:tecnológico,organizacional',
            'reason' => 'required|string|max:4000',
            'scope' => 'required|string|max:4000',
            'objective' => 'required|string|max:4000',
            'risks' => 'required|string|max:4000',
            'impacts' => 'required|string|max:4000',
            'measures' => 'required|string|max:4000',
            'criteria' => 'required|string|max:4000',
            'processes' => 'sometimes|array|list|max:250',
            'processes.*' => 'required|integer|between:1,2147483647|distinct',
            'services' => 'sometimes|array|list|max:250',
            'services.*' => 'required|integer|between:1,2147483647|distinct',
            'assets' => 'sometimes|array|list|max:250',
            'assets.*' => 'required|integer|between:1,2147483647|distinct',
            'controls' => 'sometimes|array|list|max:250',
            'controls.*' => 'required|integer|between:1,2147483647|distinct',
            'people' => 'sometimes|array|list|max:250',
            'people.*' => 'required|integer|between:1,2147483647|distinct',
            'execution' => 'required|array|list|min:1|max:100',
            'execution.*' => 'required|array:step,position_id,date',
            'execution.*.step' => 'required|string|max:4000',
            'execution.*.position_id' => 'required|integer|between:1,2147483647',
            'execution.*.date' => 'required|date_format:Y-m-d',
            'rollback' => 'required|array|list|min:1|max:100',
            'rollback.*' => 'required|array:step,position_id,date',
            'rollback.*.step' => 'required|string|max:4000',
            'rollback.*.position_id' => 'required|integer|between:1,2147483647',
            'rollback.*.date' => 'required|date_format:Y-m-d',
            'required_approvals' => 'required|integer|between:1,100',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
