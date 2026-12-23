<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('control_measure_decisions', function (Blueprint $table) {
            // Las aplicaciones originales conservan la fecha de creación de la medida.
            $table->timestampTz('linked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('control_measure_decisions', function (Blueprint $table) {
            $table->dropColumn('linked_at');
        });
    }
};
