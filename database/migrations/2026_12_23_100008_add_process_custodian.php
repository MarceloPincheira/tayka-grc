<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table) {
            $table->foreignId('custodian_position_id')->nullable()->constrained('positions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('processes')->whereNotNull('custodian_position_id')->exists()) {
            throw new RuntimeException('La reversión perdería los cargos custodios de procesos.');
        }

        Schema::table('processes', fn (Blueprint $table) => $table->dropConstrainedForeignId('custodian_position_id'));
    }
};
