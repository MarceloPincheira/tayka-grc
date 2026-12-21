<?php

namespace App\Compliance\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

final class ControlFiltersData extends Data
{
    // La bitácora y la URL distinguen los filtros omitidos de los enviados vacíos.
    public function __construct(
        public int|string|Optional|null $company_id = new Optional,
        public int|string|Optional|null $control_id = new Optional,
        public int|string|Optional|null $scope_id = new Optional,
        public string|Optional|null $date = new Optional,
        public string|Optional|null $country = new Optional,
    ) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'company_id' => 'nullable|integer|min:1',
            'control_id' => 'nullable|integer|min:1',
            'scope_id' => 'nullable|integer|min:1',
            'date' => 'nullable|date_format:Y-m-d',
            'country' => 'nullable|string|max:100',
        ];
    }

    public function company(): ?int
    {
        return $this->company_id instanceof Optional || $this->company_id === null
            ? null
            : (int) $this->company_id;
    }

    public function cutoff(string $today): string
    {
        return is_string($this->date) ? $this->date : $today;
    }
}
