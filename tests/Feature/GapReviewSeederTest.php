<?php

use App\Models\User;
use Database\Seeders\GapReviewSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

it('carga una evaluación respaldada por control y riesgos guiados de activo y proceso', function () {
    Storage::fake('private');
    $officer = User::factory()->create()->assignRole('oficial');
    $other = DB::table('companies')->insertGetId(['name' => 'Otra empresa de ejercicio', 'country' => 'CL']);
    foreach (['A.5.1' => 'Gobierno de ejercicio', 'A.8.1' => 'Tecnología de ejercicio'] as $code => $name) {
        $id = DB::table('controls')->insertGetId(compact('code', 'name'));
        DB::table('control_editions')->insert(['control_id' => $id, 'framework' => 'annex', 'edition' => 'Edición de prueba']);
    }

    $this->artisan('db:seed', ['--class' => GapReviewSeeder::class, '--no-interaction' => true])->assertSuccessful();
    $this->artisan('db:seed', ['--class' => GapReviewSeeder::class, '--no-interaction' => true])->assertSuccessful();
    $testCompany = DB::table('companies')->where('id', '<>', $other)->sole()->id;
    foreach (['assets', 'processes'] as $type) {
        expect(DB::table($type)->where('company_id', $testCompany)
            ->whereColumn('owner_position_id', 'custodian_position_id')->exists())->toBeFalse();
    }
    $this->assertDatabaseCount('control_assessments', 2);
    $this->assertDatabaseCount('risk_assessments', 4);
    $this->assertDatabaseCount('risk_controls', 2);
    $this->assertDatabaseHas('risks', ['company_id' => $testCompany, 'method' => 'asset']);
    $this->assertDatabaseHas('risks', ['company_id' => $testCompany, 'method' => 'process']);
    $this->assertDatabaseMissing('risks', ['company_id' => $other]);
    $this->actingAs($officer)->get('/?company='.$testCompany)->assertInertia(fn (Page $page) => $page
        ->has('controls', 2)
        ->where('controls.0.cells.0.verified', true)
        ->where('controls.1.cells.0.verified', true)
        ->where('controls.0.cells.0.current', 3)
        ->where('controls.0.cells.0.projected', 4)
        ->where('controls.0.cells.0.target', 4)
        ->where('controls.1.cells.0.current', 3)
        ->where('controls.1.cells.0.target', 5)
        ->has('risks', 2));
});
