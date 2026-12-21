<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('corrige la empresa sin reemplazar sus vínculos y rechaza una revisión obsoleta', function () {
    $actor = User::factory()->create()->assignRole('oficial');
    $company = DB::table('companies')->insertGetId(['name' => 'Unidad Norte', 'country' => 'Chile']);
    $person = DB::table('people')->insertGetId(['name' => 'Laura']);
    DB::table('employments')->insert(['company_id' => $company, 'person_id' => $person, 'starts_at' => now()]);
    $revision = $this->actingAs($actor)->get('/organizacion?tab=empresas')->inertiaProps('companies.0.revision');
    $url = "/organizacion/empresas/$company";
    $this->patch($url, ['name' => 'Unidad Andina', 'country' => 'Perú', 'revision' => $revision])->assertSessionHasNoErrors()->assertRedirect();
    $this->patchJson($url, ['name' => 'Cambio tardío', 'country' => 'Chile', 'revision' => $revision])
        ->assertUnprocessable()->assertJsonValidationErrors('revision');
    $this->assertDatabaseHas('companies', ['id' => $company, 'name' => 'Unidad Andina', 'country' => 'Perú']);
    $this->assertDatabaseHas('employments', ['person_id' => $person, 'company_id' => $company, 'ends_at' => null]);
    $event = DB::table('audit_events')->where('event', 'company.updated')->sole();
    expect($event->user_id)->toBe($actor->id)->and($event->object_id)->toBe((string) $company)
        ->and(json_decode($event->changes, true)['before']['name'])->toBe('Unidad Norte');
});

it('corrige la ficha independiente de su cuenta y permite retirar el contacto sin copiarlo a bitácora', function () {
    $actor = User::factory()->create()->assignRole('tecnico');
    $person = DB::table('people')->insertGetId(['name' => 'Ana', 'contact' => 'anterior@example.test']);
    $account = User::factory()->create(['person_id' => $person, 'name' => 'Nombre visible'])->assignRole('comite');
    $before = $account->fresh()->getAttributes();
    $url = "/organizacion/personas/$person";
    $revision = $this->actingAs($actor)->get('/organizacion')->inertiaProps('people.0.revision');
    $this->patch($url, ['name' => 'Ana M.', 'contact' => 'nuevo@example.test', 'revision' => $revision])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('people', ['id' => $person, 'name' => 'Ana M.', 'contact' => 'nuevo@example.test']);
    $event = DB::table('audit_events')->where('event', 'person.updated')->sole();
    expect($event->user_id)->toBe($actor->id)->and($event->object_id)->toBe((string) $person)
        ->and($event->changes)->toContain('contact');
    $this->assertStringNotContainsString('@example.test', $event->changes);
    $this->patchJson($url, ['name' => 'Otro', 'contact' => null, 'revision' => $revision])
        ->assertUnprocessable()->assertJsonValidationErrors('revision');
    $this->patch($url, ['name' => 'Ana M.', 'contact' => null, 'revision' => $this->get('/organizacion')->inertiaProps('people.0.revision')])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('people', ['id' => $person, 'contact' => null]);
    expect($account->refresh()->getAttributes())->toBe($before)->and($account->hasRole('comite'))->toBeTrue();
    $this->assertDatabaseCount('employments', 0);
});

it('impide editar sin administrar y rechaza bajas, nombres duplicados y datos de acceso o traslado', function () {
    $person = DB::table('people')->insertGetId(['name' => 'Camila']);
    $company = DB::table('companies')->insertGetId(['name' => 'Andina', 'country' => 'Chile']);
    $this->actingAs(User::factory()->create()->assignRole('comite'));
    $this->patchJson("/organizacion/empresas/$company")->assertForbidden();
    $this->patchJson("/organizacion/personas/$person")->assertForbidden();
    $page = $this->actingAs(User::factory()->create()->assignRole('oficial'))->get('/organizacion');
    DB::table('companies')->insert(['name' => 'Pacífico', 'country' => 'Chile']);
    $this->patchJson("/organizacion/empresas/$company", ['name' => 'Pacífico', 'country' => 'Chile', 'revision' => $page->inertiaProps('companies.0.revision')])
        ->assertUnprocessable()->assertJsonValidationErrors('name');
    $fields = ['name' => 'Camila R.', 'contact' => null, 'revision' => $page->inertiaProps('people.0.revision')];
    $this->patchJson("/organizacion/personas/$person", $fields + ['company_id' => $company, 'email' => 'otro@example.test'])
        ->assertUnprocessable()->assertJsonValidationErrors(['company_id', 'email']);
    DB::table('people')->where('id', $person)->update(['terminated_at' => now()]);
    $this->patchJson("/organizacion/personas/$person", $fields)->assertUnprocessable()->assertJsonValidationErrors('person_id');
    $this->assertDatabaseHas('people', ['id' => $person, 'name' => 'Camila']);
    $this->assertDatabaseHas('companies', ['id' => $company, 'name' => 'Andina']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'person.updated']);
    $this->assertDatabaseMissing('audit_events', ['event' => 'company.updated']);
});
