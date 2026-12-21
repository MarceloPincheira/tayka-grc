<?php

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

it('corrige solo el título del expediente editable en su sociedad y conserva el historial', function (string $path, string $table, string $event) {
    $officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($officer);
    $company = DB::table('companies')->insertGetId(['name' => 'Sociedad de prueba', 'country' => 'CL']);
    $otherCompany = DB::table('companies')->insertGetId(['name' => 'Otra sociedad', 'country' => 'CL']);
    $other = User::factory()->create();
    $column = $table === 'diligence_questionnaires' ? 'title' : 'name';
    $fields = match ($table) {
        'actions' => [
            'owner_position_id' => DB::table('positions')->insertGetId(['name' => 'Responsable']),
            'due_on' => today()->addMonth()->toDateString(),
        ],
        'incidents' => [
            'severity' => 'alta', 'occurred_at' => now()->subDay()->toDateTimeString(), 'measures' => 'Se aisló el servicio.',
            'service_id' => DB::table('services')->insertGetId(['name' => 'Portal', 'company_id' => $company]),
        ],
        'audits' => ['starts_on' => today()->subDays(10)->toDateString(), 'ends_on' => today()->toDateString(), 'reader_id' => $other->id],
        'diligence_questionnaires' => [
            'recipient' => 'Entidad de prueba', 'direction' => 'recibido', 'scope' => 'Pagos',
            'period_from' => today()->toDateString(), 'period_until' => today()->addWeek()->toDateString(),
            'questions' => 'A01 | ¿Hay autenticación?',
        ],
        default => throw new InvalidArgumentException("Expediente de prueba desconocido: $table"),
    };
    $this->post($path, [$column => 'Inicial', 'company_id' => $company] + $fields)->assertValid()->assertRedirect();
    $record = (array) DB::table($table)->sole();
    $id = $record['id'];
    $url = "$path/$id/titulo";
    $change = ['name' => 'Título corregido', 'previous_name' => 'Inicial'];
    if ($table !== 'audits') {
        DB::table('privilege_requests')->insert([
            'company_id' => $otherCompany, 'user_id' => $other->id, 'requested_by' => $officer->id,
            'resource' => $table === 'diligence_questionnaires' ? 'diligence' : $table, 'action' => 'manage',
            'status' => 'granted', 'reason' => 'Gestión local', 'starts_at' => now(),
        ]);
    }
    $this->actingAs($other)->post($url, $change)->assertForbidden();
    $this->actingAs($officer)->post($url, ['name' => ' '] + $change)->assertInvalid('name');
    $this->post($url, $change + ['company_id' => $otherCompany, 'status' => 'cerrado', 'resource' => 'users'])->assertValid()->assertRedirect();
    $this->post($url, ['name' => 'Otro'] + $change)->assertInvalid('previous_name');
    $this->post($url, ['previous_name' => $change['name']] + $change)->assertValid()->assertRedirect();
    $record[$column] = $change['name'];
    expect(Arr::except((array) DB::table($table)->sole(), ['updated_at']))->toEqual(Arr::except($record, ['updated_at']));

    $finished = match ($table) {
        'actions' => ['progress' => 100],
        'incidents' => ['status' => 'cerrado'],
        'audits' => ['ends_on' => today()->subDay()->toDateString()],
        'diligence_questionnaires' => ['reviewed_at' => now(), 'reviewer_id' => $officer->id],
    };
    DB::table($table)->where('id', $id)->update($finished);
    $this->post($url, ['previous_name' => $change['name'], 'name' => 'Cambio tardío'])->assertConflict();
    expect(DB::table($table)->soleValue($column))->toBe($change['name'])
        ->and(DB::table('audit_events')->where('event', $event)->count())->toBe(1);
})->with([
    ['/acciones', 'actions', 'accion.titulo'],
    ['/incidentes', 'incidents', 'incidente.titulo'],
    ['/auditorias', 'audits', 'auditoria.titulo'],
    ['/terceros', 'diligence_questionnaires', 'cuestionario.titulo'],
]);
