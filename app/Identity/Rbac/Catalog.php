<?php

namespace App\Identity\Rbac;

use LogicException;

/**
 * @phpstan-type Operation array{area:string,resource:string,label:string,type:string,scopes:string,requires:list<string>,condition:string}
 * @phpstan-type Profile array{name:string,permissions:list<string>,scopes:string}
 */
final class Catalog
{
    /** @var array<string, Operation> */
    private static array $operations = [];

    /** @var array<string, Profile> */
    private static array $profiles = [];

    /** @return array<string, Operation> */
    public static function operations(): array
    {
        if (! self::$operations) {
            self::load();
        }

        return self::$operations;
    }

    /** @return array<string, Profile> */
    public static function profiles(): array
    {
        if (! self::$profiles) {
            self::load();
        }

        return self::$profiles;
    }

    public static function root(string $code): string
    {
        $resource = explode('.', $code)[0];

        return match ($resource) {
            'privacy_cases' => 'privacy',
            'direction' => 'audits',
            default => $resource,
        };
    }

    private static function load(): void
    {
        $file = new \SplFileObject(resource_path('rbac.csv'));
        $file->setCsvControl(',', '"', '');
        $file->setFlags(\SplFileObject::READ_AHEAD | \SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY | \SplFileObject::DROP_NEW_LINE);
        $profiles = [];
        $operations = [];
        foreach ($file as $index => $row) {
            if ($row === false || $row === [null]) {
                continue;
            } if (! is_array($row) || count($row) !== 14) {
                throw new LogicException('Fila inválida en el catálogo de permisos.');
            }
            if ($index === 0) {
                foreach (array_slice($row, 8) as $heading) {
                    [$key, $name] = explode(' ', $heading, 2);
                    $profiles[$key] = ['name' => $name, 'permissions' => [], 'scopes' => $key === 'P06' ? 'R' : 'GER'];
                }

                continue;
            }
            [$area, $resource, $code, $label, $type, $scopes, $dependencies, $condition] = $row;
            if (isset($operations[$code]) || ! preg_match('/^[a-z_]+\.[a-z_]+$/D', $code)) {
                throw new LogicException('Código de permiso repetido o inválido.');
            }
            $requires = $dependencies === '' ? [] : explode(' ', $dependencies);
            $operations[$code] = compact('area', 'resource', 'label', 'type', 'scopes', 'requires', 'condition');
            foreach (array_keys($profiles) as $offset => $key) {
                if ($row[8 + $offset] === 'Sí') {
                    $profiles[$key]['permissions'][] = $code;
                    $profiles[$key]['scopes'] = implode('', array_intersect(str_split($profiles[$key]['scopes']), str_split($scopes)));
                }
            }
        }
        self::$operations = $operations;
        self::$profiles = $profiles;
    }
}
