<?php

namespace Database\Seeders\Review;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class InventorySeeder extends Seeder
{
    public function run(ReviewContext $c): void
    {
        $created = ['created_at' => now()->subDays(90), 'updated_at' => now()->subDays(90)];
        $supplier = DB::table('suppliers')->insertGetId($created + ['name' => '[Ejemplo] Proveedor de soporte']);
        $client = DB::table('clients')->insertGetId($created + ['name' => '[Ejemplo] Entidad evaluadora']);
        foreach (['Norte', 'Sur'] as $index => $region) {
            $company = ['company_id' => $c->companies[$index]] + $created;
            $assets = $company + ['owner_position_id' => $c->osi, 'custodian_position_id' => $c->cto];
            $directory = DB::table('assets')->insertGetId($assets + [
                'name' => '[Ejemplo] Directorio '.$region, 'kind' => 'Sistema',
                'sensitivity' => 'Restringida', 'criticality' => 'Crítica',
            ]);
            $permissions = DB::table('assets')->insertGetId($assets + [
                'name' => '[Ejemplo] Matriz de permisos '.$region, 'kind' => 'Información',
                'sensitivity' => 'Confidencial', 'criticality' => 'Alta',
            ]);
            $service = DB::table('services')->insertGetId($company + [
                'name' => 'Portal de operaciones [Ejemplo]', 'owner_position_id' => $c->cto,
            ]);
            $process = DB::table('processes')->insertGetId($company + [
                'name' => '[Ejemplo] Gestión de accesos '.$region, 'owner_position_id' => $c->osi,
            ]);
            $c->assets[$index] = $directory;
            $c->services[$index] = $service;
            foreach ([
                ["assets:$permissions", "assets:$directory", 'El directorio aplica los perfiles definidos en la matriz.'],
                ["assets:$directory", "services:$service", 'El portal comprueba las cuentas y sus permisos en el directorio.'],
                ["services:$service", "processes:$process", 'El equipo revisa las altas y las bajas en el portal.'],
            ] as [$source, $target, $reason]) {
                DB::table('dependencies')->insert(compact('source', 'target', 'reason') + $created);
            }

            $north = $index === 0;
            $contract = DB::table('contracts')->insertGetId($company + [
                'supplier_id' => $supplier, 'owner_position_id' => $north ? $c->cto : $c->cfo,
                'service_id' => $service, 'service' => '[Ejemplo] Soporte del directorio '.$region,
                'criticality' => 'Alta', 'starts_on' => today()->subDays(85), 'ends_on' => today()->addDays($north ? 280 : 100),
                'evaluation' => $north
                    ? 'Aprobado. El proveedor justificó los permisos del equipo de soporte.'
                    : 'En revisión. Falta confirmar la retirada de accesos después de cada intervención.',
            ]);
            if ($north) {
                $c->contract = $contract;
            }
            DB::table('integrations')->insert($company + [
                'client_id' => $client, 'service_id' => $service, 'api' => '[Ejemplo] Consulta de revisiones '.$region,
                'environment' => $north ? 'Producción' : 'Pruebas', 'permissions' => 'Solo lectura de informes autorizados',
                'data' => 'Período, estado de la revisión y número de permisos retirados.',
                'operations' => $north ? 'Listar informes y consultar su resumen.' : 'Consultar un resumen con datos de prueba.',
            ]);
        }

        $this->raci($c, $supplier, $client);
        $this->duties($c);
    }

    private function raci(ReviewContext $c, int $supplier, int $client): void
    {
        $change = now()->subDays(30);
        $activity = '[Ejemplo] Verificar los permisos de aprobación';
        $previous = [
            'type' => 'assets', 'resource_id' => $c->assets[0], 'activity' => $activity,
            'responsible_position_id' => $c->osi, 'accountable_position_id' => $c->cto,
            'consulted_position_id' => $c->cfo, 'informed_position_id' => $c->ceo,
            'starts_at' => now()->subDays(80), 'ends_at' => $change,
        ];
        DB::table('raci')->insert($previous);
        foreach ([
            ['assets', $c->assets[0], $activity, $c->cto, $c->osi, $c->cfo, $c->ceo],
            ['assets', $c->assets[1], '[Ejemplo] Identificar cuentas sin responsable', $c->cto, $c->osi, $c->cfo, $c->ceo],
            ['suppliers', $supplier, '[Ejemplo] Evaluar los accesos de soporte', $c->osi, $c->cfo, $c->cto, $c->ceo],
            ['clients', $client, '[Ejemplo] Revisar el alcance de los informes', $c->osi, $c->ceo, $c->cto, $c->cfo],
        ] as [$type, $resource, $name, $executes, $approves, $consulted, $informed]) {
            DB::table('raci')->insert([
                'type' => $type, 'resource_id' => $resource, 'activity' => $name, 'starts_at' => $change,
                'responsible_position_id' => $executes, 'accountable_position_id' => $approves,
                'consulted_position_id' => $consulted, 'informed_position_id' => $informed,
            ]);
        }
    }

    private function duties(ReviewContext $c): void
    {
        $start = CarbonImmutable::yesterday('UTC')->setTime(8, 0);
        $north = ['service_id' => $c->services[0], 'severity' => 'alta', 'escalation_id' => $c->staff];
        $rotation = ['primary_id' => $c->reviewer, 'substitute_id' => $c->author];
        DB::table('duties')->insert($north + $rotation + ['starts_at' => $start->subWeek(), 'ends_at' => $start]);
        $c->duty = DB::table('duties')->insertGetId($north + [
            'primary_id' => $c->author, 'substitute_id' => $c->reviewer,
            'starts_at' => $start, 'ends_at' => $start->addWeek(),
        ]);
        DB::table('duties')->insert($north + $rotation + ['starts_at' => $start->addWeek(), 'ends_at' => $start->addWeeks(2)]);
        DB::table('duties')->insert($rotation + [
            'service_id' => $c->services[1], 'severity' => 'critica', 'escalation_id' => $c->staff,
            'starts_at' => $start, 'ends_at' => $start->addWeek(),
        ]);
    }
}
