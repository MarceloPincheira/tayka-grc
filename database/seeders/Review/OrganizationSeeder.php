<?php

namespace Database\Seeders\Review;

use App\Identity\Models\CatalogEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class OrganizationSeeder extends Seeder
{
    public function run(ReviewContext $c): void
    {
        $since = CarbonImmutable::today()->subMonthsNoOverflow(6);
        $timestamps = ['created_at' => $since, 'updated_at' => $since];
        $c->companies = [
            DB::table('companies')->insertGetId(['name' => '[Ejemplo] Nexo Norte', 'country' => 'CL'] + $timestamps),
            DB::table('companies')->insertGetId(['name' => '[Ejemplo] Nexo Sur', 'country' => 'PE'] + $timestamps),
        ];
        $c->area = $this->entry('areas', 'Operaciones digitales',
            'Coordina la seguridad, la continuidad y el presupuesto del portal de operaciones de ambas sociedades.');
        $c->osi = $this->entry('positions', 'OSI', 'Oficial de seguridad de la información del grupo.');
        $c->cto = $this->entry('positions', 'CTO', 'Responsable de la dirección tecnológica y la continuidad del servicio.');
        $c->cfo = $this->entry('positions', 'CFO', 'Responsable de la dirección financiera y el presupuesto operativo.');
        $c->ceo = $this->entry('positions', 'CEO', 'Responsable de la dirección general de ambas sociedades.');

        [$c->author, $c->person] = $this->member($c, $since, 'Clara Nexo', 'clara.nexo@example.invalid', $c->companies[0], $c->osi,
            $this->entry('functions', 'Revisar privilegios',
                'Compara los permisos del portal con las asignaciones vigentes, solicita las bajas y conserva el informe de revisión.'));
        [$c->reviewer] = $this->member($c, $since, 'Bruno Nexo', 'bruno.nexo@example.invalid', $c->companies[1], $c->cto,
            $this->entry('functions', 'Comprobar la recuperación del servicio',
                'Coordina las pruebas de restauración, mide el tiempo de recuperación y documenta las diferencias con el origen.'));
        [$c->staff] = $this->member($c, $since, 'Vera Nexo', 'vera.nexo@example.invalid', $c->companies[0], $c->cfo,
            $this->entry('functions', 'Supervisar el presupuesto de seguridad',
                'Revisa el coste de las acciones de mejora, asigna presupuesto y comunica las desviaciones al comité.'));
        $director = DB::table('people')->insertGetId(['name' => '[Ejemplo] Darío Nexo'] + $timestamps);
        $this->assign($c, $since, $director, $c->companies[1], $c->ceo,
            $this->entry('functions', 'Dirigir la estrategia del grupo',
                'Define las prioridades de continuidad, revisa los riesgos del portal y evalúa los avances con el comité.'));
    }

    private function entry(string $type, string $name, string $description): int
    {
        return CatalogEntry::forType($type)->insertGetId(['name' => '[Ejemplo] '.$name, 'description' => $description]);
    }

    /** @return array{int, int} Identificadores de cuenta y ficha personal. */
    private function member(ReviewContext $c, CarbonImmutable $since, string $name, string $email, int $employer, int $position, int $function): array
    {
        $profile = ['name' => '[Ejemplo] '.$name, 'created_at' => $since, 'updated_at' => $since];
        $person = DB::table('people')->insertGetId($profile + ['contact' => $email]);
        $user = User::query()->insertGetId($profile + [
            'person_id' => $person, 'email' => $email, 'active' => true, 'password' => Hash::make(Str::random(64)),
        ]);
        $this->assign($c, $since, $person, $employer, $position, $function);

        return [$user, $person];
    }

    private function assign(ReviewContext $c, CarbonImmutable $since, int $person, int $employer, int $position, int $function): void
    {
        $period = ['person_id' => $person, 'starts_at' => $since];
        DB::table('employments')->insert($period + ['company_id' => $employer]);
        foreach ($c->companies as $company) {
            DB::table('assignments')->insert($period + [
                'company_id' => $company, 'area_id' => $c->area, 'position_id' => $position, 'function_id' => $function,
            ]);
        }
    }
}
