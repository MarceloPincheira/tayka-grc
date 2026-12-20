<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sgsi_declarations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->foreignId('previous_id')->nullable()->unique()->constrained('sgsi_declarations')->restrictOnDelete();
            $table->string('group_name');
            $table->text('statement');
            $table->foreignId('created_by')->constrained('users');
            $table->timestampTz('created_at');
            $table->foreignId('requested_by')->nullable()->constrained('users');
            $table->timestampTz('requested_at')->nullable();
            $table->string('certificate_reference')->nullable();
            $table->string('certifier')->nullable();
            $table->date('certified_on')->nullable();
            $table->date('valid_until')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->timestampTz('recorded_at')->nullable();
            $table->unique(['certifier', 'certificate_reference', 'certified_on'], 'sgsi_certificate_issuance');
        });
        DB::statement('ALTER TABLE sgsi_declarations ADD CONSTRAINT sgsi_declaration_state CHECK (
            ((version = 1 AND previous_id IS NULL) OR (version > 1 AND previous_id IS NOT NULL))
            AND num_nonnulls(requested_by, requested_at) IN (0, 2)
            AND num_nonnulls(certificate_reference, certifier, certified_on, valid_until, recorded_by, recorded_at) IN (0, 6)
            AND (certified_on IS NULL OR (requested_at IS NOT NULL AND valid_until >= certified_on))
        )');
        Schema::create('sgsi_declaration_companies', function (Blueprint $table) {
            $table->foreignId('declaration_id')->constrained('sgsi_declarations')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('name');
            $table->string('country');
            $table->primary(['declaration_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sgsi_declaration_companies');
        Schema::dropIfExists('sgsi_declarations');
    }
};
