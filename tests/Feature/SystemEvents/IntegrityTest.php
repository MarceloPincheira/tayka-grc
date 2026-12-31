<?php

use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function syntheticChange(): int
{
    $company = DB::table('companies')->insertGetId(['name' => 'Empresa de ejercicio', 'country' => 'CL']);

    return DB::table('actions')->insertGetId(['name' => 'Comentario interno del plan', 'company_id' => $company, 'owner_id' => User::factory()->create()->id, 'due_on' => '2027-09-01', 'progress' => 12]);
}

it('reconstruye una intervención directa sin inventar autor y sin copiar los textos', function () {
    $id = syntheticChange();
    $actions = DB::table('actions')->where('id', $id);
    $actions->update(['progress' => 89, 'name' => 'Texto privado del ejercicio']);
    $actions->update(['progress' => 89]);
    $actions->delete();
    $rows = DB::table('system_events')->where(['object_type' => 'actions', 'object_id' => (string) $id])->orderBy('id')->get();
    expect($rows->pluck('event')->all())->toBe(['data.insert', 'data.update', 'data.delete']);
    $change = $rows[1];
    expect($change->actor_id)->toBeNull()->and($change->request_id)->toBeNull()
        ->and($change->db_role)->toBe(DB::scalar('SELECT session_user'))
        ->and($change->reason)->toBe('unattributed_change')->and($change->source)->toBe('database');
    $changes = json_decode($change->details, true)['changes'];
    expect($changes['progress']['before'])->toBe(12)->and($changes['progress']['after'])->toBe(89)
        ->and($changes['name'])->toBe(['redacted' => true])->and($changes)->toHaveCount(2);
    expect($rows->toJson())->not->toContain('Texto privado', 'Comentario interno');
    expect($rows[2]->prev_hash)->toBe($change->event_hash);
});

it('marca privilegios y alteraciones de la bitácora sin reproducir credenciales', function () {
    $user = User::factory()->create();
    $user->assignRole('oficial');
    $user->update(['password' => 'Clave efímera de prueba']);
    Audit::record('demo.created', 'exercise', 8, ['private' => 'Asunto privado']);
    DB::table('audit_events')->where('event', 'demo.created')->update(['changes' => '{}']);
    $this->assertDatabaseHas('system_events', ['object_type' => 'model_has_roles', 'reason' => 'privilege_change']);
    $this->assertDatabaseHas('system_events', ['object_type' => 'audit_events', 'reason' => 'audit_mutation']);
    $data = DB::table('system_events')->get()->toJson();
    expect($data)->not->toContain($user->password, $user->email, 'Clave efímera', 'Asunto privado');
});

it('revierte la operación y su huella juntas y no permite confirmar sin registro', function () {
    $id = syntheticChange();
    $table = DB::table('actions')->where('id', $id);
    DB::beginTransaction();
    $table->update(['progress' => 88]);
    DB::rollBack();
    $this->assertDatabaseMissing('system_events', ['object_type' => 'actions', 'event' => 'data.update']);
    DB::statement("ALTER TABLE system_events ADD CONSTRAINT demo_failure CHECK (event <> 'data.update') NOT VALID");
    expect(fn () => DB::transaction(fn () => $table->update(['progress' => 66])))->toThrow(QueryException::class);
    expect($table->value('progress'))->toBe(12);
});

it('protege el registro ante edición, eliminación y vaciado', function (string $sql) {
    syntheticChange();
    expect(fn () => DB::transaction(fn () => DB::statement($sql)))->toThrow(QueryException::class, 'inmutable');
    $this->artisan('tayka:verificar-eventos')->assertSuccessful();
})->with(['UPDATE system_events SET reason=null', 'DELETE FROM system_events', 'TRUNCATE system_events']);

it('detecta alteración privilegiada y pérdida de evidencia frente a un sello previo', function () {
    $file = sys_get_temp_dir().'/'.Str::uuid().'.seal';
    $id = syntheticChange();
    try {
        $this->artisan('tayka:verificar-eventos', ['--sellar' => $file])->assertSuccessful();
        $last = DB::table('system_events')->max('id');
        DB::table('actions')->where('id', $id)->update(['progress' => 37]);
        $check = fn () => $this->artisan('tayka:verificar-eventos', ['--comprobar' => $file]);
        $check()->assertSuccessful();
        foreach (["UPDATE system_events SET details='{}' WHERE object_type='actions'", "DELETE FROM system_events WHERE object_type='users'", 'DELETE FROM system_events'] as $sql) {
            DB::beginTransaction();
            DB::statement('ALTER TABLE system_events DISABLE TRIGGER USER');
            DB::statement($sql);
            DB::statement('ALTER TABLE system_events ENABLE TRIGGER USER');
            $check()->assertFailed();
            DB::rollBack();
        }
        // La cadena restante sigue siendo válida si falta el tramo final. El sello debe detectarlo.
        DB::beginTransaction();
        DB::statement('ALTER TABLE system_events DISABLE TRIGGER USER');
        DB::table('system_events')->where('id', '>=', $last)->delete();
        DB::statement('ALTER TABLE system_events ENABLE TRIGGER USER');
        $this->artisan('tayka:verificar-eventos')->assertSuccessful();
        $check()->expectsOutputToContain('comprobante')->assertFailed();
        DB::rollBack();
        $seal = json_decode(file_get_contents($file), true);
        $seal['signature'] = str_repeat('a', 64);
        file_put_contents($file, json_encode($seal));
        $check()->assertFailed();
        file_put_contents($file, '{"id":0,"hash":"falso"}');
        $check()->assertFailed();
        $this->artisan('tayka:verificar-eventos', ['--sellar' => $file])->assertFailed();
    } finally {
        if (is_file($file)) {
            unlink($file);
        }
    }
});

it('registra el vaciado de una tabla y denuncia una protección desactivada o faltante', function () {
    DB::statement('TRUNCATE audit_events');
    $this->assertDatabaseHas('system_events', ['object_type' => 'audit_events', 'event' => 'data.truncate', 'reason' => 'audit_mutation']);
    DB::statement('ALTER TABLE actions DISABLE TRIGGER USER');
    $this->artisan('tayka:verificar-eventos')->expectsOutputToContain('actions')->assertFailed();
    DB::statement('ALTER TABLE actions ENABLE TRIGGER USER');
    DB::statement('CREATE TABLE registros_nuevos (id bigint)');
    $this->artisan('tayka:verificar-eventos')->expectsOutputToContain('registros_nuevos')->assertFailed();
});

it('distingue el permiso retirado de una versión sin copiar códigos privados de otras tablas', function () {
    $item = DB::table('permission_profile_items')->first();
    DB::table('permission_profile_items')->where(['profile_version_id' => $item->profile_version_id, 'code' => $item->code])->delete();
    $row = DB::table('system_events')->where(['object_type' => 'permission_profile_items', 'event' => 'data.delete'])->sole();
    $data = json_decode($row->details, true)['changes'];
    expect($row->reason)->toBe('privilege_change')
        ->and($data['profile_version_id']['before'])->toBe($item->profile_version_id)
        ->and($data['code'])->toBe(['after' => null, 'before' => $item->code]);
    DB::table('permission_profiles')->insert(['normalized_name' => 'caso privado', 'code' => 'PRIVADO', 'created_at' => now()]);
    $profile = DB::table('system_events')->where('object_type', 'permission_profiles')->sole();
    expect($profile->details)->not->toContain('PRIVADO');
});

it('reserva la función de escritura a las conexiones habilitadas', function () {
    $public = DB::scalar(<<<'SQL'
        SELECT count(*) FROM pg_proc p, aclexplode(coalesce(p.proacl,acldefault('f',p.proowner))) a
        WHERE p.oid = 'public.tayka_append_event(text,text,text,text,text,jsonb)'::regprocedure
          AND a.grantee=0 AND a.privilege_type='EXECUTE'
    SQL);
    expect($public)->toBe(0);
});

it('registra los cuatro cambios de cargo de inventario sin revelar el nombre de la ficha', function (string $type) {
    $owner = DB::table('positions')->insertGetId(['name' => 'Dirección de prueba']);
    $custodian = DB::table('positions')->insertGetId(['name' => 'Operación de prueba']);
    $scope = $type === 'suppliers' ? [] : ['company_id' => DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL'])];
    $id = DB::table($type)->insertGetId(['name' => 'Entidad de ejercicio',
        'owner_position_id' => $owner, 'custodian_position_id' => $custodian] + $scope);
    DB::table($type)->where('id', $id)->update(['owner_position_id' => $custodian,
        'custodian_position_id' => $owner, 'consulted_position_id' => $owner, 'informed_position_id' => $custodian,
        'name' => 'Nombre reservado']);
    $event = DB::table('system_events')->where(['object_type' => $type, 'object_id' => (string) $id,
        'event' => 'data.update'])->sole();
    $changes = json_decode($event->details, true, flags: JSON_THROW_ON_ERROR)['changes'];
    expect($changes['owner_position_id'])->toEqual(['before' => $owner, 'after' => $custodian])
        ->and($changes['custodian_position_id'])->toEqual(['before' => $custodian, 'after' => $owner])
        ->and($changes['consulted_position_id'])->toEqual(['before' => null, 'after' => $owner])
        ->and($changes['informed_position_id'])->toEqual(['before' => null, 'after' => $custodian])
        ->and($changes['name'])->toBe(['redacted' => true]);
})->with(['assets', 'processes', 'suppliers']);

it('registra el cambio de regla de información incluso sin un cargo I individual', function (string $type) {
    $scope = $type === 'suppliers' ? [] : ['company_id' => DB::table('companies')->insertGetId(['name' => 'Filial de prueba', 'country' => 'CL'])];
    $id = DB::table($type)->insertGetId(['name' => 'Elemento de ensayo'] + $scope);
    DB::table($type)->where('id', $id)->update(['inform_all_others' => true]);
    $event = DB::table('system_events')->where(['object_type' => $type, 'object_id' => (string) $id, 'event' => 'data.update'])->sole();
    $changes = json_decode($event->details, true, flags: JSON_THROW_ON_ERROR)['changes'];
    expect($changes['inform_all_others'])->toEqual(['before' => false, 'after' => true]);
})->with(['assets', 'processes', 'suppliers']);
