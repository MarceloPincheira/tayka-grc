<?php

namespace Database\Seeders\Review;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class WorkspaceSeeder extends Seeder
{
    public function run(ReviewContext $c): void
    {
        DB::table('contract_evidence')->insert([
            'contract_id' => $c->contract, 'version_id' => $c->version, 'created_by' => $c->author, 'created_at' => now()->subDays(10),
        ]);
        DB::table('privilege_requests')->insert([
            'company_id' => $c->companies[0], 'resource' => 'actions', 'resource_id' => $c->action, 'action' => 'manage',
            'user_id' => $c->staff, 'requested_by' => $c->reviewer, 'decided_by' => $c->author, 'status' => 'rejected',
            'reason' => '[Ejemplo] Actualizar el plan de revisión de permisos durante el cierre presupuestario.',
            'starts_at' => now()->subDays(5), 'ends_at' => now()->subDay(),
            'created_at' => now()->subDays(7), 'updated_at' => now()->subDays(6),
        ]);
        $this->discussions($c);
        $this->indicators($c);

        // Avisos de práctica exclusivos del oficial. No se encolan entregas ni recordatorios.
        DB::table('inbox_messages')->insert([
            [
                'user_id' => $c->viewer, 'key' => "evaluacion.ejemplo.$c->risk", 'url' => "/riesgos?id=$c->risk",
                'message' => '[Ejemplo] Compara el riesgo de privilegios excesivos antes y después de la revisión de accesos.',
            ],
            [
                'user_id' => $c->viewer, 'key' => "compromiso.ejemplo.$c->action", 'url' => "/acciones?id=$c->action",
                'message' => '[Ejemplo] Consulta el avance de la revisión de permisos y las fechas acordadas con cada tercero.',
            ],
        ]);
    }

    private function discussions(ReviewContext $c): void
    {
        foreach ($c->companies as $company) {
            DB::table('channels')->insert(['company_id' => $company, 'chat' => true, 'slack' => false]);
        }
        $request = DB::table('document_versions as v')->join('documents as d', 'v.document_id', 'd.id')
            ->where('v.id', $c->version)->value('d.request_id');
        foreach ([
            [$c->companies[0], 'findings', $c->finding, $c->reviewer, 'chat', 6,
                'Validemos el retiro de los permisos con una muestra de los traslados del período.'],
            [$c->companies[0], 'evidence_requests', $request, $c->author, 'chat', 10,
                'El respaldo de esta revisión incluye la suspensión de las dos cuentas sin actividad.'],
            [$c->companies[0], 'risks', $c->risk, $c->author, 'chat', 8,
                '¿Qué ocurre con los permisos de aprobación cuando una persona cambia de equipo?'],
            [$c->companies[0], 'risks', $c->risk, $c->reviewer, 'chat', 7,
                'El directorio conserva los grupos hasta la revisión manual. Probaremos retirarlos al cambiar la asignación.'],
            [$c->companies[0], 'actions', $c->action, $c->staff, 'chat', 6,
                'Reservamos presupuesto para probar la retirada automática de permisos en el portal.'],
            [$c->companies[0], 'risks', $c->risk, $c->author, 'private', 5,
                'Verificar con el comité si el riesgo residual permite mantener la revisión manual durante la transición.'],
            [$c->companies[1], 'controls', $c->controls[1], $c->reviewer, 'chat', 4,
                'Ya se suspenden las cuentas sin actividad durante 45 días. Estamos verificando los permisos al reactivarlas.'],
            [$c->companies[1], 'controls', $c->controls[1], $c->author, 'private', 3,
                'Pedir una muestra de las reactivaciones antes de cerrar la revisión del control.'],
        ] as [$company, $resource, $object, $author, $kind, $days, $body]) {
            DB::table('discussion_entries')->insert([
                'company_id' => $company, 'resource' => $resource, 'object_id' => $object,
                'user_id' => $author, 'kind' => $kind, 'body' => '[Ejemplo] '.$body, 'created_at' => now()->subDays($days),
            ]);
        }
    }

    private function indicators(ReviewContext $c): void
    {
        foreach ($c->companies as $index => $company) {
            $north = $index === 0;
            $this->series($company, $c->author, [
                'name' => '[Ejemplo] Revisiones de privilegios completadas a tiempo', 'kind' => 'KPI',
                'unit' => '%', 'direction' => 'min', 'threshold' => 95,
            ], $north ? [79, 84, 90, 93, 96, 98] : [76, 81, 86, 85, 90, 92]);
            $this->series($company, $c->reviewer, [
                'name' => '[Ejemplo] Tiempo de recuperación del portal', 'kind' => 'KRI',
                'unit' => 'minutos', 'direction' => 'max', 'threshold' => 120,
            ], $north ? [148, 134, 111, 105, 88, 74] : [165, 152, 143, 116, 108, 96]);
            $this->series($company, $c->reviewer, [
                'name' => '[Ejemplo] Bajas automáticas de permisos', 'kind' => 'OKR',
                'objective' => 'Retirar los permisos al cambiar de cargo sin esperar a la revisión trimestral.',
                'unit' => '%', 'direction' => 'min', 'threshold' => 90,
            ], $north ? [32, 41, 49, 56, 60, 68] : [28, 39, 54, 65, 72, 81]);
        }
    }

    /**
     * @param  array{name:string, kind:string, unit:string, direction:string, threshold:int, objective?:string}  $indicator
     * @param  list<int>  $values
     */
    private function series(int $company, int $author, array $indicator, array $values): void
    {
        $today = CarbonImmutable::today();
        $start = $today->subMonthsNoOverflow(count($values) - 1);
        $id = DB::table('indicators')->insertGetId($indicator + [
            'company_id' => $company, 'created_at' => $start, 'updated_at' => $start,
        ]);
        $rows = [];
        foreach ($values as $index => $value) {
            $period = $today->subMonthsNoOverflow(count($values) - 1 - $index);
            $rows[] = [
                'indicator_id' => $id, 'user_id' => $author, 'period' => $period,
                'value' => $value, 'created_at' => $period, 'updated_at' => $period,
            ];
        }
        DB::table('measurements')->insert($rows);
    }
}
