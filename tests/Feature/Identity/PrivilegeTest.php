<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

it('describe los permisos globales sin presuponer un grupo empresarial', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($officer)->get('/accesos')->assertOk()->assertInertia(fn (Page $page) => $page
        ->where('profiles.0.code', 'P01')->where('profiles.0.scopes', 'G')
        ->where('profiles.0.description', fn (string $text) => str_contains($text, 'organización') && ! str_contains($text, 'grupo')));
});

it('no deriva permisos de una empresa, filtra acciones y alcance y revoca al vencer sin scheduler', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $person = DB::table('people')->insertGetId(['name' => 'Elisa']);
    $user = User::factory()->create(['person_id' => $person]);
    $company = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'Chile']);
    DB::table('employments')->insert(['person_id' => $person, 'company_id' => $company, 'starts_at' => now()]);
    $asset = DB::table('assets')->insertGetId(['company_id' => $company, 'name' => 'Registro sintético']);
    $risk = DB::table('risks')->insertGetId(['company_id' => $company, 'asset_id' => $asset, 'name' => 'Escenario',
        'threat' => 'Interrupción', 'vulnerability' => 'Dependencia', 'owner_id' => $officer->id]);
    $this->actingAs($officer)->post('/accesos', [
        'user_id' => $user->id, 'resource' => 'permission', 'permission_code' => 'risks.view', 'resource_id' => $risk, 'company_id' => $company,
        'action' => 'grant', 'scope_kind' => 'R', 'scope_type' => 'risks', 'starts_at' => now()->toDateTimeString(), 'ends_at' => now()->addHour()->toDateTimeString(), 'reason' => 'Revisión individual',
    ])->assertRedirect();
    expect($user->allows('view', 'risks', $risk, $company))->toBeFalse();
    $this->post('/accesos/'.DB::table('privilege_requests')->value('id').'/aprobar')->assertRedirect();
    expect($user->allows('view', 'risks', $risk, $company))->toBeTrue()
        ->and($user->allows('view', 'risks', $risk, $company + 1))->toBeFalse()
        ->and($user->allows('view', 'risks', $risk + 1, $company))->toBeFalse()
        ->and($user->allows('view', 'risks'))->toBeFalse()
        ->and($user->allows('manage', 'risks', $risk, $company))->toBeFalse();
    $this->travel(61)->minutes();
    expect($user->allows('view', 'risks', $risk, $company))->toBeFalse();
});

it('impide la autoelevación técnica, el acceso implícito y la concesión sin aprobación', function () {
    $technical = User::factory()->create()->assignRole('tecnico');
    $other = User::factory()->create();
    $grant = ['resource' => 'document', 'action' => 'manage', 'reason' => 'Revisar políticas'];
    $this->actingAs($technical)->post('/accesos', $grant + ['user_id' => $technical->id])->assertForbidden();
    $this->post('/accesos', $grant + ['user_id' => $other->id])->assertForbidden();
    $this->post('/accesos/1/aprobar')->assertForbidden();
    $this->assertDatabaseCount('privilege_requests', 0);
    expect($technical->allows('view', 'document'))->toBeFalse()
        ->and($technical->allows('view', 'risks'))->toBeFalse()
        ->and($other->allows('view', 'document'))->toBeFalse();
    $this->assertDatabaseHas('audit_events', ['event' => 'privilege.denied']);
});

it('mantiene pendiente de verificación la aprobación Slack aunque haya aprobado el oficial', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $user = User::factory()->create();
    $this->actingAs($officer)->post('/accesos', ['user_id' => $user->id, 'resource' => 'permission', 'action' => 'grant', 'starts_at' => now()->toDateTimeString(), 'permission_code' => 'document.view', 'scope_kind' => 'G', 'group_confirmed' => true, 'indefinite' => true, 'slack_url' => 'https://tayka.slack.com/archives/C111/p555', 'reason' => 'Validar políticas'])->assertRedirect();
    $id = DB::table('privilege_requests')->value('id');
    $this->post("/accesos/$id/aprobar")->assertRedirect();
    expect($user->allows('view', 'document'))->toBeFalse();
    $this->assertDatabaseHas('privilege_requests', ['status' => 'verification']);
    $this->post("/accesos/$id/verificar", ['reason' => 'Concesión comprobada'])->assertRedirect();
    expect($user->allows('view', 'document'))->toBeTrue();
    $this->post("/accesos/$id/revocar", ['reason' => 'Revisión terminada'])->assertRedirect();
    expect($user->allows('view', 'document'))->toBeFalse();
});

it('aplica los cambios del oficial solo tras una decisión del comité', function (string $vote, bool $approved) {
    $officer = User::factory()->create()->assignRole('oficial');
    $member = User::factory()->create()->assignRole('comite');
    $this->actingAs($officer)->post('/accesos', ['user_id' => $officer->id, 'action' => 'grant', 'resource' => 'tecnico', 'group_confirmed' => true, 'reason' => 'Operación de sistemas'])->assertRedirect();
    $request = DB::table('privilege_requests')->first();
    $this->post("/accesos/$request->id/aprobar")->assertForbidden();
    expect($officer->fresh()->hasRole('tecnico'))->toBeFalse();
    $this->actingAs($member)->post("/comite/asuntos/$request->committee_id/abrir", ['quorum' => 1, 'majority' => 51, 'deadline' => now()->addDay()->toDateTimeString()])->assertRedirect();
    $this->post("/comite/asuntos/$request->committee_id/votar", ['vote' => $vote])->assertRedirect();
    expect($officer->fresh()->hasRole('tecnico'))->toBe($approved);
    $this->assertDatabaseHas('privilege_requests', ['id' => $request->id, 'status' => $approved ? 'granted' : 'rejected']);
})->with([['si', true], ['no', false]]);

it('impide otorgar permisos funcionales o roles a una cuenta de auditor de certificación', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $auditor = User::factory()->create();
    $company = DB::table('companies')->insertGetId(['name' => 'Sur', 'country' => 'Chile']);
    $request = ['user_id' => $auditor->id, 'resource' => 'permission', 'action' => 'grant', 'starts_at' => now()->toDateTimeString(), 'permission_code' => 'actions.view', 'scope_kind' => 'G', 'group_confirmed' => true, 'indefinite' => true, 'reason' => 'Trabajo de revisión'];
    $this->actingAs($officer)->post('/accesos', $request)->assertRedirect();
    $id = DB::table('privilege_requests')->value('id');
    $audit = DB::table('audits')->insertGetId(['company_id' => $company, 'name' => 'Auditoría ISO', 'starts_on' => today(), 'ends_on' => today()->addDay(), 'versions' => '[]']);
    DB::table('audit_readers')->insert(['audit_id' => $audit, 'user_id' => $auditor->id]);
    $this->post("/accesos/$id/aprobar")->assertRedirect();
    $this->assertDatabaseHas('privilege_requests', ['id' => $id, 'status' => 'revoked']);
    $this->postJson('/accesos', $request)->assertUnprocessable();
    $this->postJson('/accesos', ['user_id' => $auditor->id, 'resource' => 'comite', 'action' => 'grant', 'group_confirmed' => true, 'reason' => 'Intento de alta'])->assertUnprocessable();
    expect($auditor->allows('manage', 'actions', null, $company))->toBeFalse();
});

it('retira el rol sin alterar los demás permisos y mantiene la decisión histórica', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $tech = User::factory()->create()->assignRole('tecnico');
    $form = ['user_id' => $tech->id, 'resource' => 'comite', 'action' => 'grant', 'group_confirmed' => true, 'reason' => 'Participación temporal'];
    $this->actingAs($tech)->post('/accesos', $form)->assertForbidden();
    $this->actingAs($officer)->post('/accesos', $form)->assertRedirect();
    $id = DB::table('privilege_requests')->value('id');
    $this->post("/accesos/$id/aprobar")->assertRedirect();
    expect($tech->fresh()->hasRole('comite'))->toBeTrue();
    $this->post('/accesos', array_replace($form, ['action' => 'remove']))->assertRedirect();
    $this->post('/accesos/'.DB::table('privilege_requests')->max('id').'/aprobar')->assertRedirect();
    expect($tech->fresh()->hasRole('tecnico'))->toBeTrue()->and($tech->fresh()->hasRole('comite'))->toBeFalse();
    $this->assertDatabaseHas('privilege_requests', ['id' => $id, 'status' => 'revoked']);
});
