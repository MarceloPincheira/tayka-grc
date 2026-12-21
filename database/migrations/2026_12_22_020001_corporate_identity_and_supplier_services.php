<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corporate_groups', function (Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary();
            $table->string('name');
            $table->unsignedInteger('revision');
            $table->timestamps();
        });
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('legal_name')->nullable();
            $table->string('trade_name')->nullable();
            $table->unsignedInteger('revision')->default(1);
        });
        Schema::create('supplier_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('contracting_company_id')->nullable()->constrained('companies');
            $table->string('service');
            $table->foreignId('owner_position_id')->constrained('positions');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('criticality')->nullable();
            $table->text('evaluation')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->index(['company_id', 'supplier_id']);
            $table->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_services');
        Schema::table('suppliers', fn (Blueprint $table) => $table->dropColumn(['legal_name', 'trade_name', 'revision']));
        Schema::dropIfExists('corporate_groups');
    }
};
