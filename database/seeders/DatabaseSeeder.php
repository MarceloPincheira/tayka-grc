<?php

namespace Database\Seeders;

use App\Compliance\Actions\IsoImport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $path = config('tayka.iso_seed_path');
        if ($path !== null && (! is_string($path) || ! is_readable($path) || ! is_file($path))) {
            throw new RuntimeException('No se puede leer la fuente ISO configurada para la carga base.');
        }

        DB::transaction(function () use ($path): void {
            foreach (['arranque', 'tecnico', 'oficial', 'comite'] as $role) {
                DB::table('roles')->insertOrIgnore(['name' => $role, 'guard_name' => 'web']);
            }
            if ($path !== null) {
                $json = file_get_contents($path);
                if ($json === false || strlen($json) > 8 * 1024 * 1024) {
                    throw new RuntimeException('No se pudo leer la fuente ISO o excede 8 MiB.');
                }
                app(IsoImport::class)->run($json, true);
            }
        });
    }
}
