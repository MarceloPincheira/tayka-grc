<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_cuts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('audit_id')->constrained();
            $t->date('date');
            $t->text('snapshot');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
        });
        Schema::create('review_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cut_id')->constrained('review_cuts');
            $t->string('template');
            $t->string('format');
            $t->text('content');
            $t->string('sha256', 64);
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
        });
        Schema::create('review_dossiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('audit_id')->constrained();
            $t->foreignId('reader_id')->constrained('users');
            $t->foreignId('author_id')->constrained('users');
            $t->text('entries');
            $t->timestampTz('created_at');
        });
        Schema::create('review_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('scope_id')->constrained('control_scopes');
            $t->string('framework');
            $t->string('name');
            $t->integer('revision');
            $t->text('questions');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
            $t->unique(['scope_id', 'framework', 'name', 'revision']);
        });
        Schema::create('review_lists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('audit_id')->constrained();
            $t->foreignId('template')->constrained('review_templates');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
        });
        Schema::create('review_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('list')->constrained('review_lists');
            $t->integer('point');
            $t->string('result');
            $t->text('text');
            $t->foreignId('version_id')->nullable()->constrained('document_versions');
            $t->foreignId('finding_id')->nullable()->constrained('findings');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
            $t->index(['list', 'point']);
        });
        Schema::create('review_minutes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cut_id')->constrained('review_cuts');
            $t->text('details');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
        });
        Schema::create('review_amendments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('minute')->constrained('review_minutes');
            $t->text('text');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
        });
        Schema::create('review_agreements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('audit_id')->constrained();
            $t->foreignId('minute')->nullable()->constrained('review_minutes');
            $t->foreignId('committee')->nullable()->constrained('committee_minutes');
            $t->foreignId('action')->constrained('actions');
            $t->text('text');
            $t->date('due_on');
            $t->foreignId('owner_position_id')->nullable()->constrained('positions');
            $t->foreignId('owner_id')->nullable()->constrained('users');
            $t->foreignId('version_id')->nullable()->constrained('document_versions');
            $t->timestampTz('closed_at')->nullable();
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
            $t->unique(['minute', 'action']);
            $t->unique(['committee', 'action']);
        });
        Schema::create('review_metrics', function (Blueprint $t) {
            $t->foreignId('company_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->jsonb('metrics');
            $t->primary(['company_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['metrics', 'agreements', 'amendments', 'minutes', 'answers', 'lists', 'templates', 'dossiers', 'reports', 'cuts'] as $table) {
            Schema::dropIfExists('review_'.$table);
        }
    }
};
