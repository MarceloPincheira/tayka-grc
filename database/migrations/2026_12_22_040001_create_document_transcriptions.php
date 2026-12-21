<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_transcriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('document_versions');
            $table->unsignedInteger('revision');
            $table->string('source_sha256', 64);
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('markdown');
            $table->text('notice');
            $table->timestampTz('created_at');
            $table->unique(['version_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_transcriptions');
    }
};
