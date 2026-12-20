<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('control_decisions', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->constrained('users');
            $table->date('review_on')->nullable();
        });
        Schema::table('control_assessments', function (Blueprint $table) {
            $table->foreignId('document_version_id')->nullable()->constrained('document_versions');
        });
        Schema::table('control_scopes', function (Blueprint $table) {
            $table->string('extension_role')->nullable();
        });
        Schema::create('legal_obligations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('decision_id')->constrained('control_decisions');
            $table->string('regulation');
            $table->string('article');
            $table->text('duty');
            $table->foreignId('owner_id')->constrained('users');
            $table->date('valid_from');
            $table->date('valid_until');
            $table->string('status');
            $table->foreignId('version_id')->nullable()->constrained('document_versions');
            $table->foreignId('author_id')->constrained('users');
            $table->timestampsTz();
            $table->index(['decision_id', 'valid_from', 'valid_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_obligations');
        Schema::table('control_scopes', fn (Blueprint $table) => $table->dropColumn('extension_role'));
        Schema::table('control_assessments', fn (Blueprint $table) => $table->dropConstrainedForeignId('document_version_id'));
        Schema::table('control_decisions', function (Blueprint $table) {
            $table->dropColumn('review_on');
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
