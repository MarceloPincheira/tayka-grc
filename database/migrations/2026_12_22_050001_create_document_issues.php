<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('document_versions');
            $table->string('format', 4);
            $table->string('status', 32);
            $table->string('label', 64);
            $table->date('valid_from');
            $table->date('valid_until');
            $table->timestampTz('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->char('source_sha256', 64);
            $table->char('sha256', 64);
            $table->unsignedInteger('bytes');
            $table->text('content');
            $table->unique(['version_id', 'format', 'status', 'label', 'valid_from', 'valid_until'], 'document_issues_per_state');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_issues');
    }
};
