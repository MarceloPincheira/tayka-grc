<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controls', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
        });
        Schema::create('control_editions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('control_id')->constrained();
            $t->string('framework');
            $t->string('edition');
            $t->text('guidance')->nullable();
            $t->unique(['control_id', 'framework', 'edition']);
        });
        Schema::create('control_scopes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('service');
            $t->date('period_from');
            $t->date('period_until');
            $t->text('processes');
            $t->text('stakeholders');
            $t->text('needs');
            $t->smallInteger('cis_group')->nullable();
            $t->string('cis_edition')->nullable();
            $t->unique(['company_id', 'service', 'period_from', 'period_until']);
        });
        Schema::create('control_decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('scope_id')->constrained('control_scopes');
            $t->foreignId('control_id')->constrained();
            $t->foreignId('edition_id')->constrained('control_editions');
            $t->boolean('applicable');
            $t->text('justification');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
            $t->unique(['scope_id', 'control_id']);
        });
        Schema::create('control_equivalents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('control_id')->constrained();
            $t->foreignId('equivalent_id')->constrained('controls');
            $t->unique(['control_id', 'equivalent_id']);
        });
        Schema::create('benchmarks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained();
            foreach (['technology', 'profile', 'version', 'source', 'result'] as $key) {
                $t->string($key);
            }
            $t->date('tested_on');
            $t->foreignId('author_id')->constrained('users');
            $t->string('import_key')->nullable()->unique();
        });
        Schema::create('evidence_rules', function (Blueprint $t) {
            $t->foreignId('company_id')->primary()->constrained();
            $t->boolean('segregation')->default(true);
            $t->string('extension_role')->default('oficial');
        });
        Schema::create('evidence_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users');
            $t->string('title');
            $t->jsonb('decision_ids');
            $t->integer('interval_days');
            $t->date('next_start')->nullable()->index();
            $t->date('period_from');
            $t->date('period_until');
            $t->date('due_on');
        });
        Schema::create('evidence_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('schedule_id')->constrained('evidence_schedules');
            $t->foreignId('decision_id')->constrained('control_decisions');
            $t->foreignId('company_id')->constrained();
            $t->foreignId('owner_id')->constrained('users');
            $t->string('title');
            $t->date('period_from');
            $t->date('period_until');
            $t->date('original_due_on');
            $t->date('due_on')->index();
            $t->string('status')->default('open');
            $t->unique(['schedule_id', 'decision_id', 'period_from']);
        });
        Schema::create('evidence_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('request_id')->constrained('evidence_requests');
            $t->foreignId('author_id')->constrained('users');
            $t->string('kind');
            $t->text('note');
            $t->date('date')->nullable();
            $t->timestampTz('created_at');
            $t->boolean('approved')->nullable();
            $t->text('comment')->nullable();
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->timestampTz('reviewed_at')->nullable();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('title');
            $t->string('kind');
            $t->foreignId('request_id')->nullable()->unique()->constrained('evidence_requests');
        });
        Schema::create('document_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained();
            $t->foreignId('company_id')->constrained();
            $t->string('title');
            $t->integer('number');
            $t->string('status')->default('pending');
            $t->foreignId('author_id')->constrained('users');
            $t->timestampTz('created_at');
            $t->string('object_key')->unique();
            $t->string('mime');
            $t->integer('bytes');
            $t->string('sha256', 64);
            $t->timestampTz('confirmed_at')->nullable();
            $t->timestampTz('damaged_at')->nullable();
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->timestampTz('reviewed_at')->nullable();
            $t->text('comment')->nullable();
            $t->timestampTz('published_at')->nullable();
            $t->timestampTz('obsolete_at')->nullable();
            $t->date('valid_from');
            $t->date('valid_until');
            $t->integer('reading_days')->nullable();
            $t->boolean('confirmation')->default(true);
            $t->foreignId('target_company_id')->nullable()->constrained('companies');
            $t->foreignId('area_id')->nullable()->constrained('areas');
            $t->foreignId('position_id')->nullable()->constrained('positions');
            $t->unique(['document_id', 'number']);
        });
        Schema::create('document_readers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->timestampTz('granted_at');
            $t->timestampTz('revoked_at')->nullable();
            $t->unique(['document_id', 'user_id']);
        });
        Schema::create('document_readings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('version_id')->constrained('document_versions');
            $t->foreignId('person_id')->nullable()->constrained('people');
            $t->foreignId('user_id')->nullable()->constrained();
            $t->foreignId('author_id')->constrained('users');
            $t->date('read_on');
            $t->timestampTz('created_at');
            $t->text('proof')->nullable();
            $t->unique(['version_id', 'user_id']);
            $t->unique(['version_id', 'person_id']);
        });
        Schema::create('control_support', function (Blueprint $t) {
            $t->id();
            $t->foreignId('decision_id')->constrained('control_decisions');
            $t->foreignId('version_id')->constrained('document_versions');
            $t->timestampTz('created_at');
            $t->unique(['decision_id', 'version_id']);
        });
        Schema::create('control_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('decision_id')->constrained('control_decisions');
            $t->foreignId('version_id')->nullable()->constrained('document_versions');
            $t->foreignId('owner_id')->constrained('users');
            $t->foreignId('author_id')->constrained('users');
            $t->boolean('implemented');
            $t->smallInteger('current_level')->nullable();
            $t->smallInteger('target_level')->nullable();
            $t->text('measure');
            $t->text('justification');
            $t->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        foreach (['control_assessments', 'control_support', 'document_readings', 'document_readers', 'document_versions', 'documents',
            'evidence_events', 'evidence_requests', 'evidence_schedules', 'evidence_rules', 'benchmarks', 'control_equivalents',
            'control_decisions', 'control_scopes', 'control_editions', 'controls'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
