<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->company = DB::table('companies')->insertGetId(['name' => 'Escuela Ártica', 'country' => 'CL']);
    $this->other = DB::table('companies')->insertGetId(['name' => 'Escuela Austral', 'country' => 'CL']);
    $this->position = DB::table('positions')->insertGetId(['name' => 'Coordinación']);
    $this->person = DB::table('people')->insertGetId(['name' => 'Titular del curso']);
    $this->student = User::factory()->create(['person_id' => $this->person]);
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($this->officer);
    DB::table('assignments')->insert([
        'person_id' => $this->person, 'company_id' => $this->company, 'position_id' => $this->position, 'starts_at' => now()->subDay(),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Laboratorio']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Analizar']),
    ]);
    $this->course = [
        'company_id' => $this->company, 'owner_position_id' => $this->position, 'author_id' => $this->officer->id,
        'name' => 'Protección en línea', 'objective' => 'Clasificar activos', 'starts_on' => '2027-01-04', 'due_on' => '2027-01-06',
        'attendance_required' => true, 'areas' => '[]', 'positions' => '[]',
    ];
    $this->id = DB::table('training_campaigns')->insertGetId($this->course);
    DB::table('training_materials')->insert(['record_id' => $this->id, 'version' => 1, 'author_id' => $this->officer->id,
        'details' => json_encode(['material' => 'Lectura de prueba'])]);
    DB::table('training_assignments')->insert([
        ['campaign_id' => $this->id, 'person_id' => $this->person, 'read_at' => '2027-01-05 12:00:00', 'passed_at' => null],
        ['campaign_id' => $this->id, 'person_id' => DB::table('people')->insertGetId(['name' => 'Otra participante']), 'read_at' => null, 'passed_at' => '2027-01-05 13:00:00'],
    ]);
    $foreign = DB::table('training_campaigns')->insertGetId(['company_id' => $this->other] + $this->course);
    DB::table('training_assignments')->insert(['campaign_id' => $foreign, 'person_id' => $this->person]);
});

it('busca por nombre y empresa antes de paginar, conserva los filtros y limita los recuentos', function () {
    DB::table('training_campaigns')->insert(array_fill(0, 26, ['name' => 'Otro curso'] + $this->course));
    $previous = DB::table('training_campaigns')->insertGetId(['starts_on' => '2026-12-21'] + $this->course);
    DB::table('training_assignments')->insert(['campaign_id' => $previous, 'person_id' => $this->person]);
    $filters = "q=PROTECCION&year=2027&company=$this->company";
    $this->get("/capacitacion?$filters")->assertInertia(fn (Page $p) => $p
        ->where('today', today()->toDateString())->where('hasPersonal', false)->where('hasPlan', true)
        ->has('records', 1)->where('records.0.id', $this->id)->where('more', false)
        ->has('filterCompanies', 2)->has('byCompany', 1)->has('byCampaign', 1)
        ->where('totals.invited', 2)->where('totals.passed', 1));
    $this->get('/capacitacion?q=articA&page=2')->assertInertia(fn (Page $p) => $p
        ->has('records', 3)->where('page', 2)->where('totals.invited', 3)->where('more', false));
    $this->get("/capacitacion?$filters&id=$this->id")->assertInertia(fn (Page $p) => $p
        ->where('detail.id', $this->id)->where('year', 2027)
        ->where('filters.q', 'PROTECCION')->where('filters.company', $this->company)->where('filters.scope', 'all'));
    $this->get('/capacitacion?q=%25')->assertInertia(fn (Page $p) => $p->has('records', 0)->where('totals.invited', 0));
});

it('separa los indicadores de gestión de la inscripción vigente del titular, incluso tras una baja', function () {
    $this->student->assignRole('oficial');
    $this->actingAs($this->student)->get('/capacitacion')->assertInertia(fn (Page $p) => $p
        ->where('hasPersonal', true)->has('records', 2)->where('totals.invited', 3)->has('personal', 1));
    $this->get('/capacitacion?scope=mine')->assertInertia(fn (Page $p) => $p
        ->where('hasPlan', true)->where('filters.scope', 'mine')->has('records', 1)->where('records.0.id', $this->id)
        ->missing('totals')->missing('byCompany')->missing('byCampaign')->has('personal', 1)
        ->has("personal.$this->id", 3)->where("personal.$this->id.read_at", '2027-01-05 12:00:00')
        ->where("personal.$this->id.passed_at", null)->where("personal.$this->id.attended_at", null));
    $this->get('/capacitacion?scope=mine&q=noexiste')->assertInertia(fn (Page $p) => $p
        ->where('hasPersonal', true)->has('records', 0)->has('personal', 0));
    DB::table('assignments')->where('person_id', $this->person)->update(['ends_at' => now()]);
    $this->get('/capacitacion?scope=mine')->assertInertia(fn (Page $p) => $p
        ->where('hasPersonal', false)->has('records', 0)->has('personal', 0));
    $this->get("/capacitacion?id=$this->id&scope=mine")->assertInertia(fn (Page $p) => $p->where('detail.id', $this->id));
});

it('restringe las opciones, resultados y estados personales al alcance y la página de la cuenta', function () {
    for ($i = 0; $i < 25; $i++) {
        $id = DB::table('training_campaigns')->insertGetId(['name' => 'Curso adicional '.$i] + $this->course);
        DB::table('training_assignments')->insert(['campaign_id' => $id, 'person_id' => $this->person]);
    }
    $this->actingAs($this->student)->get('/capacitacion')->assertInertia(fn (Page $p) => $p
        ->where('hasPlan', false)->has('filterCompanies', 1)->where('filterCompanies.0.id', $this->company)->missing('totals')
        ->has('records', 25)->where('more', true)->has('personal', 25)->missing("personal.$this->id"));
    $this->get('/capacitacion?page=2')->assertInertia(fn (Page $p) => $p
        ->has('records', 1)->has('personal', 1)->has("personal.$this->id"));
    $this->get("/capacitacion?company=$this->other")->assertInertia(fn (Page $p) => $p
        ->has('records', 0)->has('personal', 0)->missing('totals')->has('filterCompanies', 1));
    $this->get('/capacitacion?q=Austral')->assertInertia(fn (Page $p) => $p->has('records', 0));
});

it('valida la búsqueda y rechaza los intentos de escoger otra persona', function () {
    $this->getJson('/capacitacion?'.http_build_query([
        'q' => str_repeat('x', 151), 'scope' => 'other', 'company' => -1, 'person_id' => $this->person, 'actor_id' => $this->officer->id,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['q', 'scope', 'company', 'person_id', 'actor_id']);
});

it('conserva la búsqueda y la página al gestionar la ficha o confirmar una lectura', function () {
    $query = http_build_query(['q' => 'Ártica & equipo', 'company' => $this->company, 'year' => 2027, 'scope' => 'mine', 'page' => 2, 'id' => $this->id]);
    $detail = "/capacitacion?$query";
    $item = DB::table('training_assignments')->where('person_id', $this->person)->where('campaign_id', $this->id)->value('id');
    $this->actingAs($this->student)->from(url("$detail&next=https://otra.example.test"))->post("/capacitacion/$this->id/asignaciones/$item/lectura", ['version' => 1])
        ->assertSessionHas('success')->assertRedirect($detail);

    $this->actingAs($this->officer)->from("/capacitacion?q=equipo&id=$this->id")->post("/capacitacion/$this->id/nomina", ['version' => 1])
        ->assertSessionHas('success')->assertRedirect("/capacitacion?q=equipo&id=$this->id");
});

it('vuelve solo a la ficha afectada si el origen o los filtros no son válidos', function () {
    $detail = "/capacitacion?id=$this->id";
    foreach (["https://otra.example.test$detail&q=externo", "/otra?id=$this->id&q=otra", '/capacitacion?q=otra&id='.($this->id + 1), "$detail&scope=privado", "$detail&page=-1", "$detail&q[]=curso"] as $source) {
        $this->from($source)->post("/capacitacion/$this->id/nomina", ['version' => 1])->assertSessionHas('success')->assertRedirect($detail);
    }
});
