<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('asset_codings')->insertOrIgnore([
            'name' => 'Servicio',
            'prefix' => 'SER',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // La codificación puede haber sido adoptada por activos o modificada por el administrador.
    }
};
