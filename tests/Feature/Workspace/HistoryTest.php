<?php

use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Pest\PendingCalls\TestCall;
use Spatie\Permission\Models\Role;
use Tests\Support\RiskEvidence;
use Tests\TestCase;

/**
 * @return array{company:int, author:User, owner:int, control:int, version:int, riskId:int, url:string, assessment:array<string,mixed>}
 */
function historyScenario(TestCall|TestCase $case): array
{
    $company = DB::table('companies')->insertGetId(['name' => 'Unidad de prueba', 'country' => 'CL']);
    $person = DB::table('people')->insertGetId(['name' => 'Persona de ensayo']);
    $author = User::factory()->create(['person_id' => $person, 'name' => 'Autora de prueba'])
        ->assignRole(Role::findOrCreate('oficial'));
    $case->actingAs($author);
    $owner = DB::table('positions')->insertGetId(['name' => 'OSI']);
    DB::table('assignments')->insert([
        'company_id' => $company, 'person_id' => $person,
        'position_id' => DB::table('positions')->insertGetId(['name' => 'Analista de prueba']),
        'area_id' => DB::table('areas')->insertGetId(['name' => 'Área de ensayo']),
        'function_id' => DB::table('functions')->insertGetId(['name' => 'Función de ensayo']),
        'starts_at' => now()->subDay(), 'ends_at' => now()->addMinute(),
    ]);
    [$control, $version] = RiskEvidence::create($company, $author);
    $case->post('/riesgos', [
        'name' => 'Escenario de ensayo', 'owner_position_id' => $owner, 'company_id' => $company,
        'asset_id' => DB::table('assets')->insertGetId(['name' => 'Activo de ensayo', 'company_id' => $company]),
        'threat' => 'Incendio', 'vulnerability' => 'Falta de detección', 'controls' => [$control],
    ])->assertRedirect()->assertValid();
    $riskId = DB::table('risks')->sole()->id;
    $url = "/espacio/historial/risks/$riskId/$company";
    $assessment = [
        'kind' => 'inherente', 'likelihood' => 4, 'impact' => 5, 'scale' => 5,
        'assessed_on' => today()->toDateString(), 'justification' => 'Texto privado de ensayo', 'controls' => [$control],
    ];
    $case->post("/riesgos/$riskId/evaluaciones", $assessment)->assertRedirect()->assertValid();

    return compact('company', 'author', 'owner', 'control', 'version', 'riskId', 'url', 'assessment');
}

it('reconstruye la evaluación, el cambio de cargo y la decisión con su autor y efecto en cada fecha', function () {
    ['owner' => $owner, 'version' => $version, 'riskId' => $riskId, 'url' => $url] = historyScenario($this);
    $this->travel(2)->minutes();
    $next = DB::table('positions')->insertGetId(['name' => 'Coordinación']);
    $this->post("/riesgos/$riskId/propietario", [
        'previous_owner_position_id' => $owner, 'owner_position_id' => $next,
    ])->assertRedirect()->assertValid();
    $this->post("/riesgos/$riskId/decisiones", [
        'kind' => 'aceptacion', 'limits' => 'Solo lectura', 'conditions' => 'Con registro',
    ])->assertRedirect()->assertValid();

    $this->getJson($url)->assertOk()->assertJsonCount(4, 'events')
        ->assertJsonPath('events.0.event', 'riesgo.decision')->assertJsonPath('events.0.effect', 'Aceptación vigente')
        ->assertJsonPath('events.0.owner', 'Coordinación')->assertJsonPath('events.0.actor_positions', [])
        ->assertJsonPath('events.1.event', 'riesgo.propietario')->assertJsonPath('events.1.previous_owner', 'OSI')
        ->assertJsonPath('events.1.owner', 'Coordinación')
        ->assertJsonPath('events.2.event', 'riesgo.evaluado')->assertJsonPath('events.2.effect', 'Inherente · 20')
        ->assertJsonPath('events.2.owner', 'OSI')->assertJsonPath('events.2.actor', 'Autora de prueba')
        ->assertJsonPath('events.2.actor_positions', ['Analista de prueba'])
        ->assertJsonPath('events.2.versions', [$version])->assertJsonPath('events.3.event', 'riesgo.registrado')
        ->assertDontSee('Texto privado de ensayo');
});

it('separa los permisos de consulta y descarga y protege las simulaciones ajenas', function () {
    ['company' => $company, 'author' => $author, 'control' => $control, 'version' => $version, 'riskId' => $riskId, 'url' => $url, 'assessment' => $assessment] = historyScenario($this);
    $this->post("/riesgos/$riskId/evaluaciones", ['kind' => 'simulacion', 'controls' => []] + $assessment)
        ->assertRedirect()->assertValid();
    $reader = User::factory()->create();
    foreach (['risks', 'control'] as $permission) {
        DB::table('privilege_requests')->insert([
            'user_id' => $reader->id, 'requested_by' => $author->id, 'resource' => $permission,
            'company_id' => $company, 'status' => 'granted', 'action' => 'view',
            'reason' => 'Revisión', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
        ]);
    }
    $this->actingAs($reader)->getJson($url)->assertOk()->assertJsonCount(2, 'events')
        ->assertJsonPath('events.0.event', 'riesgo.evaluado')->assertJsonPath('events.0.versions', []);
    $this->getJson("/espacio/historial/controls/$control/$company")->assertOk()
        ->assertJsonPath('events.0.versions', [])->assertJsonMissing(['version' => $version]);
    $this->get("/evidencias/versiones/$version")->assertForbidden();
    $this->travel(2)->hours();
    $this->getJson($url)->assertNotFound();
});

it('presenta los cambios de responsable y el avance sin publicar los campos libres de la bitácora', function () {
    ['company' => $company, 'owner' => $owner] = historyScenario($this);
    $next = DB::table('positions')->insertGetId(['name' => 'Supervisión']);
    $id = DB::table('actions')->insertGetId([
        'company_id' => $company, 'name' => 'Acción de ensayo', 'owner_position_id' => $next, 'due_on' => today(),
    ]);
    Audit::record('accion.avance', 'actions', $id, [
        'previous_owner_position_id' => $owner, 'owner_position_id' => $next,
        'progress' => 40, 'note' => 'Contenido no autorizado',
    ]);
    $this->getJson("/espacio/historial/actions/$id/$company")->assertOk()
        ->assertJsonPath('events.0.effect', 'Avance del 40 %')->assertJsonPath('events.0.owner', 'Supervisión')
        ->assertJsonPath('events.0.previous_owner', 'OSI')->assertDontSee('Contenido no autorizado');
});

it('conserva la denominación de los cargos del autor y del responsable al renombrarlos en el catálogo', function () {
    ['url' => $url] = historyScenario($this);
    $this->travel(1)->second();
    foreach (DB::table('positions')->get() as $position) {
        DB::table('positions')->where('id', $position->id)->update(['name' => 'Nuevo '.$position->id]);
        Audit::record('catalog.updated', 'positions', $position->id, ['before' => ['name' => $position->name]]);
    }
    $this->getJson($url)->assertOk()->assertJsonPath('events.0.owner', 'OSI')
        ->assertJsonPath('events.0.actor_positions', ['Analista de prueba']);
});

it('permite abrir la versión aprobada del historial de una solicitud y vuelve a comprobar el permiso', function () {
    ['company' => $company, 'version' => $version] = historyScenario($this);
    $disk = Storage::fake('private');
    $disk->put(DB::table('document_versions')->where('id', $version)->value('object_key'),
        Crypt::encryptString(base64_encode('x')));
    $request = DB::table('evidence_requests')->sole()->id;
    Audit::record('evidence.approved', 'document_version', $version, ['request_id' => $request]);
    $url = "/espacio/historial/evidence_requests/$request/$company";
    $this->getJson($url)->assertOk()->assertJsonPath('events.0.versions', [$version]);
    $this->get("/evidencias/versiones/$version")->assertOk()->assertDownload()->assertContent('x');
    $this->actingAs(User::factory()->create())->getJson($url)->assertNotFound();
    $this->get("/evidencias/versiones/$version")->assertForbidden();
});
