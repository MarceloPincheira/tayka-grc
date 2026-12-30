<?php

namespace App\Workspace\Queries;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

enum IndicatorMetric: string
{
    case Incidents = 'incidents';
    case Readings = 'document_readings';

    public function unit(): string
    {
        return match ($this) {
            self::Incidents => 'incidentes',
            self::Readings => 'lecturas',
        };
    }

    /** @return array{string, string} */
    private function permission(): array
    {
        return match ($this) {
            self::Incidents => ['view', 'incidents'],
            self::Readings => ['manage', 'document'],
        };
    }

    public function authorized(User $actor, int $company): bool
    {
        [$action, $resource] = $this->permission();

        return $actor->allows($action, $resource, null, $company);
    }

    /**
     * @param  list<int>  $companies
     * @return list<int>
     */
    public function authorizedCompanies(User $actor, array $companies): array
    {
        [$action, $resource] = $this->permission();
        // El permiso global incluye las suplencias vigentes en incidentes.
        if (! $companies || $actor->allows($action, $resource)) {
            return $companies;
        }

        $allowed = Scope::companies($actor, $resource, $action)->pluck('id')->all();

        return array_values(array_intersect($companies, $allowed));
    }

    /** @return array{key: string, label: string, description: string, unit: string} */
    public function describe(): array
    {
        return [
            'key' => $this->value,
            'label' => match ($this) {
                self::Incidents => 'Incidentes registrados',
                self::Readings => 'Lecturas documentales confirmadas',
            },
            'description' => match ($this) {
                self::Incidents => 'Cuenta los incidentes registrados en Tayka GRC cuya fecha de ocurrencia cae en el período.',
                self::Readings => 'Cuenta las confirmaciones de lectura de versiones de la empresa por fecha de lectura.',
            },
            'unit' => $this->unit(),
        ];
    }

    public function calculate(int $company, string $from, string $until): int
    {
        return $this->records($company, $from, $until)->count();
    }

    public function records(int $company, string $from, string $until): Builder
    {
        return match ($this) {
            self::Incidents => DB::table('incidents')->where('company_id', $company)
                ->where('occurred_at', '>=', $from)
                ->where('occurred_at', '<', Carbon::parse($until)->addDay()->toDateString()),
            self::Readings => DB::table('document_readings as r')
                ->join('document_versions as v', 'r.version_id', 'v.id')
                ->where('v.company_id', $company)->whereBetween('r.read_on', [$from, $until]),
        };
    }
}
