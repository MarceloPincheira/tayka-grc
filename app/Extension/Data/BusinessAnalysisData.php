<?php

namespace App\Extension\Data;

use Spatie\LaravelData\Data;

final class BusinessAnalysisData extends Data
{
    /**
     * @param  list<array<string,mixed>>  $impacts
     * @param  list<int|numeric-string>  $services
     * @param  list<int|numeric-string>  $assets
     * @param  list<int|numeric-string>  $suppliers
     */
    public function __construct(
        public int $company_id,
        public string $name,
        public int $owner_position_id,
        public int $process_id,
        public array $impacts,
        public int $maximum,
        public int $rto,
        public int $rpo,
        public ?int $version = null,
        public array $services = [],
        public array $assets = [],
        public array $suppliers = [],
    ) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'required|integer|between:1,2147483647',
            'name' => 'required|string|max:255',
            'owner_position_id' => 'required|integer|between:1,2147483647',
            'version' => 'nullable|integer|between:1,2147483647',
            'process_id' => 'required|integer|between:1,2147483647',
            'impacts' => 'required|array|list|min:1|max:50',
            'impacts.*' => 'required|array:minutes,impact',
            'impacts.*.minutes' => 'required|integer|between:1,2147483647|distinct',
            'impacts.*.impact' => 'required|string|max:4000',
            'maximum' => 'required|integer|between:1,2147483647',
            'rto' => 'required|integer|between:0,2147483647|lte:maximum',
            'rpo' => 'required|integer|between:0,2147483647',
            'services' => 'sometimes|array|list|max:250',
            'services.*' => 'required|integer|between:1,2147483647|distinct',
            'assets' => 'sometimes|array|list|max:250',
            'assets.*' => 'required|integer|between:1,2147483647|distinct',
            'suppliers' => 'sometimes|array|list|max:250',
            'suppliers.*' => 'required|integer|between:1,2147483647|distinct',
            'actor_id' => 'prohibited',
            'author_id' => 'prohibited',
            'user_id' => 'prohibited',
        ];
    }
}
