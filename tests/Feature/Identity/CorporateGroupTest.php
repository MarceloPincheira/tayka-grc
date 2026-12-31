<?php

use App\Identity\Models\CorporateGroup;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $this->company = DB::table('companies')->insertGetId(['name' => 'Álamo Sur', 'country' => 'CL']);
});

it('reserva el nombre del grupo y su alias para altas y cambios sin excluir otras sociedades', function () {
    $this->put('/organizacion/grupo', ['name' => 'Álamo Azul', 'revision' => 0])->assertValid();
    $revision = $this->get('/organizacion?tab=empresas')->inertiaProps('companies.0.revision');
    foreach (['Álamo Azul', 'GRUPO  Alamo  azul', 'álamo azul'] as $name) {
        $fields = ['name' => $name, 'country' => 'CL'];
        $this->postJson('/organizacion/empresas', $fields)->assertInvalid('name');
        $this->patchJson("/organizacion/empresas/{$this->company}", $fields + ['revision' => $revision])->assertInvalid('name');
    }

    $this->post('/organizacion/empresas', ['name' => 'Grupo Álamo Azul Servicios SpA', 'country' => 'CL'])->assertValid();
    $this->assertDatabaseCount('companies', 2);
    $this->assertDatabaseHas('companies', ['id' => $this->company, 'name' => 'Álamo Sur']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'company.updated']);
    expect(DB::table('audit_events')->where('event', 'company.created')->count())->toBe(1);
});

it('rechaza definir el grupo como una empresa existente incluso si se indica como custodia', function () {
    $this->putJson('/organizacion/grupo', ['name' => 'Grupo ALAMO sur', 'revision' => 0,
        'shared_sgsi' => true, 'registration_company_id' => $this->company])->assertInvalid('name');
    $this->assertDatabaseCount('corporate_groups', 0);
    $this->put('/organizacion/grupo', ['name' => 'Grupo de los Álamos', 'revision' => 0])->assertValid();
    $this->putJson('/organizacion/grupo', ['name' => 'Álamo Sur', 'revision' => 1])->assertInvalid('name');
    $this->assertDatabaseHas('corporate_groups', ['name' => 'Grupo de los Álamos', 'revision' => 1]);
    $this->postJson('/organizacion/empresas', ['name' => 'De los álamos', 'country' => 'CL'])->assertInvalid('name');
});

it('exige una desactivación explícita, revoca la custodia y conserva la revisión al volver a configurar', function () {
    $fields = ['name' => 'Grupo Horizonte', 'revision' => 0, 'shared_sgsi' => true, 'registration_company_id' => $this->company];
    $this->put('/organizacion/grupo', $fields)->assertValid();
    $off = ['enabled' => false, 'revision' => 1];
    $this->putJson('/organizacion/grupo', ['revision' => 1])->assertInvalid('name');
    $this->putJson('/organizacion/grupo', $off + $fields)->assertInvalid('shared_sgsi');
    $actor = auth()->user();
    $this->actingAs(User::factory()->create()->assignRole('comite'))->putJson('/organizacion/grupo', $off)->assertForbidden();
    $this->actingAs($actor)->put('/organizacion/grupo', $off)->assertRedirect()->assertValid();
    expect(CorporateGroup::current())->toBe(['name' => null, 'revision' => 2, 'registration_company_id' => null]);
    expect(CorporateGroup::sharedSgsi())->toBeNull();
    $this->putJson('/organizacion/grupo', $off)->assertInvalid('revision');
    $this->putJson('/organizacion/grupo', $fields)->assertInvalid('revision');
    $this->put('/organizacion/grupo', ['name' => 'Grupo Cenit', 'revision' => 2])->assertValid();
    expect(CorporateGroup::current())->toBe(['name' => 'Grupo Cenit', 'revision' => 3, 'registration_company_id' => null]);
    $this->assertDatabaseCount('companies', 1);
    expect(DB::table('audit_events')->where('event', 'organization.group.updated')->count())->toBe(3);
});

it('impide otra identidad activa incluso con una clave distinta en la base', function () {
    $this->put('/organizacion/grupo', ['name' => 'Álamo Azul', 'revision' => 0])->assertValid();
    expect(fn () => DB::table('corporate_groups')->insert(['id' => 2, 'name' => 'Otro nombre', 'revision' => 1]))
        ->toThrow(QueryException::class, 'corporate_groups_singleton');
});

it('impide una custodia sin grupo en la base', function () {
    expect(fn () => DB::table('corporate_groups')->insert(['id' => 1, 'name' => null, 'revision' => 1, 'registration_company_id' => $this->company]))
        ->toThrow(QueryException::class, 'corporate_groups_identity');
});
