<?php

namespace App\Compliance\Policies;

use App\Models\User;

final class BenchmarkPolicy
{
    /** Los permisos de escritura y de inventario se comprueban además para cada fila. */
    public static function import(User $user): bool
    {
        return $user->allows('manage', 'control', null, null, 'benchmarks.import')
            && $user->allows('manage', 'control', null, null, 'frameworks.catalog');
    }
}
