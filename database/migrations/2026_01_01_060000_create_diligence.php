<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diligence_questionnaires', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('previous_id')->nullable()->constrained('diligence_questionnaires');
            $t->string('title');
            $t->string('direction');
            $t->string('recipient');
            $t->string('scope');
            $t->date('period_from');
            $t->date('period_until');
            $t->foreignId('author_id')->constrained('users');
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->timestampTz('reviewed_at')->nullable();
            $t->text('clarification')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'scope', 'period_from', 'period_until']);
        });
        Schema::create('diligence_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('questionnaire_id')->constrained('diligence_questionnaires');
            $t->foreignId('previous_id')->nullable()->constrained('diligence_answers');
            $t->string('code');
            $t->text('question');
            $t->string('comparison');
            $t->text('answer')->nullable();
            $t->string('metric')->nullable();
            $t->string('value')->nullable();
            $t->foreignId('owner_id')->nullable()->constrained('users');
            $t->foreignId('area_id')->nullable()->constrained();
            $t->date('due_on')->nullable();
            $t->foreignId('author_id')->nullable()->constrained('users');
            $t->timestampTz('answered_at')->nullable();
            $t->jsonb('versions')->default('[]');
            $t->jsonb('controls')->default('[]');
            $t->timestamps();
            $t->unique(['questionnaire_id', 'code']);
        });
        Schema::create('diligence_library', function (Blueprint $t) {
            $t->id();
            $t->foreignId('answer_id')->constrained('diligence_answers');
            $t->foreignId('owner_id')->constrained('users');
            $t->foreignId('approved_by')->constrained('users');
            $t->string('scope');
            $t->timestampTz('invalidated_at')->nullable();
            $t->timestamps();
            $t->unique(['answer_id', 'scope']);
        });
        Schema::create('diligence_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('recipient');
            $t->string('name');
            $t->jsonb('fields');
            $t->jsonb('exclude_codes');
            $t->jsonb('exclude_versions');
            $t->text('redactions');
            $t->foreignId('author_id')->constrained('users');
            $t->timestamps();
        });
        Schema::create('diligence_packages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('questionnaire_id')->constrained('diligence_questionnaires');
            $t->foreignId('profile_id')->constrained('diligence_profiles');
            $t->foreignId('authorized_by')->constrained('users');
            $t->foreignId('sender_id')->constrained('users');
            $t->string('recipient');
            $t->jsonb('versions');
            $t->jsonb('answer_ids');
            $t->string('object_key')->unique();
            $t->string('sha256', 64);
            $t->timestampTz('downloaded_at')->nullable();
            $t->timestampTz('sent_at')->nullable();
            $t->foreignId('confirmed_by')->nullable()->constrained('users');
            $t->timestamps();
        });
        Schema::create('diligence_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('package_id')->constrained('diligence_packages');
            $t->foreignId('version_id')->constrained('document_versions');
            $t->timestampTz('created_at');
            $t->unique(['package_id', 'version_id']);
        });
    }

    public function down(): void
    {
        foreach (['alerts', 'packages', 'profiles', 'library', 'answers', 'questionnaires'] as $table) {
            Schema::dropIfExists('diligence_'.$table);
        }
    }
};
