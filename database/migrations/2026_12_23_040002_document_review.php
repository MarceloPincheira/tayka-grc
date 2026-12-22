<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('version_id')->constrained('document_versions');
            $t->string('format');
            $t->string('origin');
            $t->string('sha256', 64);
            $t->text('content');
            $t->string('signer')->nullable();
            $t->date('signed_on')->nullable();
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
            $t->unique(['version_id', 'format', 'origin']);
        });
        Schema::create('review_drafts', function (Blueprint $t) {
            $t->foreignId('version_id')->primary()->constrained('document_versions');
            $t->text('markdown');
            $t->integer('revision');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('saved_at');
        });
        Schema::create('review_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('version_id')->constrained('document_versions');
            $t->foreignId('thread')->nullable()->constrained('review_notes');
            $t->string('kind');
            $t->text('details');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
            $t->foreignId('resolved_by')->nullable()->constrained('users');
            $t->timestampTz('resolved_at')->nullable();
            $t->boolean('accepted')->nullable();
            $t->index(['version_id', 'kind']);
        });
        Schema::create('review_rules', function (Blueprint $t) {
            $t->foreignId('company_id')->constrained();
            $t->string('kind');
            $t->smallInteger('count');
            $t->boolean('independent');
            $t->primary(['company_id', 'kind']);
        });
        Schema::create('review_votes', function (Blueprint $t) {
            $t->foreignId('version_id')->constrained('document_versions');
            $t->foreignId('user_id')->constrained();
            $t->string('sha256', 64);
            $t->smallInteger('required');
            $t->boolean('independent');
            $t->text('comment')->nullable();
            $t->timestampTz('created_at');
            $t->primary(['version_id', 'user_id']);
        });
        Schema::create('review_schedules', function (Blueprint $t) {
            $t->foreignId('version_id')->primary()->constrained('document_versions');
            $t->foreignId('owner_id')->constrained('users');
            $t->date('due_on')->index();
            $t->integer('days');
        });
        Schema::create('review_suggestions', function (Blueprint $t) {
            $t->id();
            $t->string('type');
            $t->bigInteger('target');
            $t->foreignId('user_id')->constrained();
            $t->text('sources');
            $t->text('text');
            $t->text('decision')->nullable();
            $t->boolean('accepted')->nullable();
            $t->timestampTz('created_at');
            $t->timestampTz('decided_at')->nullable();
            $t->index(['type', 'target', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['suggestions', 'schedules', 'votes', 'rules', 'notes', 'drafts', 'files'] as $table) {
            Schema::dropIfExists('review_'.$table);
        }
    }
};
