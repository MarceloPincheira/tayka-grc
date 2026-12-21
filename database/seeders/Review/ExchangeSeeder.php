<?php

namespace Database\Seeders\Review;

use App\Exchange\Services\ImportPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class ExchangeSeeder extends Seeder
{
    public function run(ReviewContext $c): void
    {
        $company = $c->companies[0];
        $action = DB::table('actions')->where(['id' => $c->action, 'company_id' => $company])->firstOrFail();
        $positions = DB::table('positions')->whereIn('id', [$action->owner_position_id, $c->cto])->pluck('name', 'id');
        $columns = [
            ['field' => 'corporate_code', 'header' => 'ID del grupo'],
            ['field' => 'local_code', 'header' => 'Referencia local'],
            ['field' => 'name', 'header' => 'Acción de mejora'],
            ['field' => 'owner_position', 'header' => 'Cargo responsable'],
            ['field' => 'due_on', 'header' => 'Plazo interno'],
            ['field' => 'progress', 'header' => 'Avance (%)'],
            ['field' => 'origin_type', 'header' => 'Tipo de origen'],
            ['field' => 'origin_id', 'header' => 'ID de origen'],
        ];
        $owner = ['company_id' => $company, 'user_id' => $c->viewer, 'created_at' => now(), 'updated_at' => now()];
        $template = DB::table('exchange_templates')->insertGetId($owner + [
            'name' => '[Ejemplo] Seguimiento de accesos', 'columns' => json_encode($columns, JSON_THROW_ON_ERROR),
        ]);

        // La primera fila propone actualizar el avance. La segunda permite revisar un alta sin aplicar la carga.
        $rows = [
            ['number' => 2, 'fields' => [
                'corporate_code' => ImportPlan::corporate($action), 'local_code' => 'EJ-ACC-01', 'name' => $action->name,
                'owner_position' => $positions[$action->owner_position_id], 'due_on' => $action->due_on,
                'progress' => (string) min(99, $action->progress + 10), 'origin_type' => 'risk', 'origin_id' => (string) $c->risk,
            ]],
            ['number' => 3, 'fields' => [
                'corporate_code' => '', 'local_code' => 'EJ-ACC-02', 'name' => '[Ejemplo] Automatizar la suspensión de cuentas inactivas',
                'owner_position' => $positions[$c->cto], 'due_on' => today()->addWeeks(4)->toDateString(),
                'progress' => '0', 'origin_type' => 'risk', 'origin_id' => (string) $c->risk,
            ]],
        ];
        $json = json_encode($rows, JSON_THROW_ON_ERROR);
        DB::table('exchange_batches')->insert($owner + [
            'template_id' => $template, 'rows' => $json, 'checksum' => hash('sha256', $json),
        ]);
    }
}
