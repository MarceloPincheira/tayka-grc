<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El número de un registro antiguo no permite inferir su tabla.
        Schema::table('privilege_requests', function (Blueprint $table) {
            $table->string('inventory_type', 32)->nullable();
        });
        Schema::table('contracts', function (Blueprint $table) {
            $table->foreignId('service_id')->nullable()->constrained('services');
        });
    }

    public function down(): void
    {
        Schema::table('contracts', fn (Blueprint $table) => $table->dropConstrainedForeignId('service_id'));
        Schema::table('privilege_requests', fn (Blueprint $table) => $table->dropColumn('inventory_type'));
    }
};
