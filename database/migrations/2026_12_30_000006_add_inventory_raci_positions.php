<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['assets', 'processes', 'suppliers'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('consulted_position_id')->nullable()->constrained('positions')->restrictOnDelete();
                $table->foreignId('informed_position_id')->nullable()->constrained('positions')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE assets, processes, suppliers IN ACCESS EXCLUSIVE MODE');
        foreach (self::TABLES as $name) {
            if (DB::table($name)->whereNotNull('consulted_position_id')->orWhereNotNull('informed_position_id')->exists()) {
                throw new RuntimeException('La reversión perdería cargos de consulta o información de la matriz RACI.');
            }
        }
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('consulted_position_id');
                $table->dropConstrainedForeignId('informed_position_id');
            });
        }
    }
};
