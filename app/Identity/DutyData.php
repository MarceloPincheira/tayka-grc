<?php

namespace App\Identity;

final class DutyData extends DutyContactsData
{
    public function __construct(
        int $primary_id,
        int $substitute_id,
        int $escalation_id,
        public int $service_id,
        public string $severity,
        public string $starts_at,
        public string $ends_at,
    ) {
        parent::__construct($primary_id, $substitute_id, $escalation_id);
    }

    public static function rules(): array
    {
        return parent::rules() + [
            'service_id' => 'required|integer|exists:services,id',
            'severity' => 'required|string|in:baja,media,alta,critica',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
        ];
    }
}
