<?php

use App\Identity\Policies\AccessPolicy;
use App\Identity\Rbac\Catalog;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use Spatie\Permission\Models\Role;

it('distingue la configuración opcional del grupo de las operaciones para todas las empresas', function () {
    $operations = Catalog::operations();
    expect($operations['directory.group']['label'])->toContain('grupo');
    foreach ($operations as $code => $operation) {
        if ($code !== 'directory.group') {
            expect($operation['label'].' '.$operation['condition'])->not->toMatch('/\b(grupo|filial|filiales)\b/iu');
        }
    }
});

it('caracteriza las operaciones históricas y conserva solo acciones conocidas', function () {
    $pairs = [];
    foreach (AccessPolicy::RESOURCES as $resource) {
        foreach (AccessPolicy::actionsFor($resource) as $action) {
            $pairs[] = "$resource.$action";
        }
    }
    expect(array_unique($pairs))->toHaveCount(43);
    $actor = User::factory()->create();
    $actor->assignRole(Role::findOrCreate('oficial'));
    expect($actor->allows('invented', 'control'))->toBeFalse();
});

it('verifica la matriz completa de los seis perfiles, sin ciclos ni operaciones implícitas', function () {
    $operations = Catalog::operations();
    expect($operations)->toHaveCount(272);
    $walk = function (string $code, array $seen) use (&$walk, $operations) {
        expect($seen)->not->toContain($code);
        foreach ($operations[$code]['requires'] as $dependency) {
            expect($operations[$dependency]['type'])->toBe('Configurable');
            $walk($dependency, [...$seen, $code]);
        }
    };
    $actor = User::factory()->create();
    $actor->assignRole(Role::findOrCreate('oficial'));
    foreach ($operations as $code => $operation) {
        $walk($code, []);
        expect(Permissions::allows($actor, $code))->toBe(in_array($code, Catalog::profiles()['P01']['permissions'], true));
    }
    expect(Permissions::allows($actor, 'profiles.future'))->toBeFalse();
    expect(array_map(fn ($p) => [count($p['permissions']), $p['scopes']], Catalog::profiles()))->toBe([
        'P01' => [235, 'G'], 'P02' => [2, 'GE'], 'P03' => [6, 'GE'], 'P04' => [7, 'GE'], 'P05' => [4, 'GER'], 'P06' => [1, 'R'],
    ]);
});
