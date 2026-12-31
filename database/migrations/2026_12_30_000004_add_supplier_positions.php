<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->foreignId('owner_position_id')->nullable()->constrained('positions')->restrictOnDelete();
            $table->foreignId('custodian_position_id')->nullable()->constrained('positions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE suppliers IN ACCESS EXCLUSIVE MODE');
        if (DB::table('suppliers')->whereNotNull('owner_position_id')->orWhereNotNull('custodian_position_id')->exists()) {
            throw new RuntimeException('La reversión perdería las asignaciones de propiedad o custodia de proveedores.');
        }

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('custodian_position_id');
            $table->dropConstrainedForeignId('owner_position_id');
        });
    }
};
