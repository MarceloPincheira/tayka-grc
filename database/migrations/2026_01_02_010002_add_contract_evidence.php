<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El respaldo inicial permanece en contracts.document_version_id.
        Schema::create('contract_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts');
            $table->foreignId('version_id')->constrained('document_versions');
            $table->foreignId('created_by')->constrained('users');
            $table->timestampTz('created_at');
            $table->unique(['contract_id', 'version_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_evidence');
    }
};
