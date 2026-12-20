<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_meetings', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamp('starts_at');
            $t->timestamps();
        });
        Schema::create('committee_topics', function (Blueprint $t) {
            $t->id();
            $t->foreignId('meeting_id')->nullable()->constrained('committee_meetings');
            $t->string('title');
            $t->text('details')->nullable();
            $t->string('origin_type');
            $t->unsignedBigInteger('origin_id');
            $t->index(['origin_type', 'origin_id']);
            $t->string('status')->default('agenda');
            $t->boolean('urgent')->default(false);
            $t->unsignedSmallInteger('quorum')->nullable();
            $t->unsignedSmallInteger('majority')->nullable();
            $t->json('electorate')->nullable();
            $t->timestamp('deadline')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->json('snapshot')->nullable();
            $t->timestamps();
        });
        Schema::create('committee_votes', function (Blueprint $t) {
            $t->foreignId('topic_id')->constrained('committee_topics');
            $t->foreignId('user_id')->constrained();
            $t->string('vote');
            $t->timestamp('created_at');
            $t->primary(['topic_id', 'user_id']);
        });
        Schema::create('committee_minutes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('meeting_id')->constrained('committee_meetings');
            $t->unsignedInteger('version');
            $t->json('attendees');
            $t->json('signers');
            $t->json('agreements');
            $t->text('deliberations');
            $t->timestamp('official_at')->nullable();
            $t->timestamps();
            $t->unique(['meeting_id', 'version']);
        });
        Schema::create('minute_signatures', function (Blueprint $t) {
            $t->foreignId('minute_id')->constrained('committee_minutes');
            $t->foreignId('user_id')->constrained();
            $t->timestamp('reviewed_at');
            $t->timestamp('signed_at')->nullable();
            $t->primary(['minute_id', 'user_id']);
        });
        Schema::create('minute_amendments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('minute_id')->constrained('committee_minutes');
            $t->foreignId('user_id')->constrained();
            $t->text('correction');
            $t->timestamp('created_at');
        });
        Schema::create('substitutions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('holder_id')->constrained('users');
            $t->foreignId('delegate_id')->constrained('users');
            $t->foreignId('topic_id')->nullable()->constrained('committee_topics');
            $t->json('permissions');
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('reported_at')->nullable();
            $t->json('report')->nullable();
            $t->timestamps();
        });

        Schema::create('risks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('asset_id')->constrained();
            $t->foreignId('owner_id')->constrained('users');
            $t->string('name');
            $t->text('threat');
            $t->text('vulnerability');
            $t->timestamps();
        });
        Schema::create('risk_controls', function (Blueprint $t) {
            $t->foreignId('risk_id')->constrained();
            $t->foreignId('control_id')->constrained();
            $t->primary(['risk_id', 'control_id']);
        });
        Schema::create('risk_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('risk_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('kind');
            $t->unsignedInteger('score');
            $t->unsignedSmallInteger('likelihood');
            $t->unsignedSmallInteger('impact');
            $t->unsignedSmallInteger('scale');
            $t->date('assessed_on');
            $t->text('justification');
            $t->json('support');
            $t->timestamps();
            $t->index(['risk_id', 'kind', 'assessed_on']);
        });
        Schema::create('risk_decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('risk_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('topic_id')->nullable()->constrained('committee_topics');
            $t->string('kind');
            $t->text('conditions');
            $t->text('limits');
            $t->text('compensation')->nullable();
            $t->date('review_on')->nullable();
            $t->date('expires_on')->nullable();
            $t->string('status');
            $t->timestamps();
        });
        Schema::create('actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('owner_id')->constrained('users');
            $t->string('name');
            $t->date('due_on');
            $t->unsignedSmallInteger('progress')->default(0);
            $t->json('versions')->default('[]');
            $t->timestamps();
        });
        Schema::create('action_origins', function (Blueprint $t) {
            $t->foreignId('action_id')->constrained();
            $t->string('origin_type');
            $t->unsignedBigInteger('origin_id');
            $t->text('effect')->nullable();
            $t->timestamps();
            $t->primary(['action_id', 'origin_type', 'origin_id']);
        });
        Schema::create('action_commitments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('action_id')->constrained();
            $t->string('recipient');
            $t->date('due_on');
            $t->timestamps();
            $t->unique(['action_id', 'recipient']);
        });
        Schema::create('incidents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('name');
            $t->foreignId('service_id')->constrained();
            $t->string('severity');
            $t->timestamp('occurred_at');
            $t->foreignId('duty_id')->nullable()->constrained('duties');
            $t->json('contacts')->nullable();
            $t->text('measures');
            $t->string('status')->default('abierto');
            $t->json('versions');
            $t->timestamps();
        });
        Schema::create('incident_risks', function (Blueprint $t) {
            $t->foreignId('incident_id')->constrained();
            $t->foreignId('risk_id')->constrained();
            $t->primary(['incident_id', 'risk_id']);
        });
        Schema::create('audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('name');
            $t->date('starts_on');
            $t->date('ends_on');
            $t->json('versions');
            $t->timestamps();
        });
        Schema::create('audit_readers', function (Blueprint $t) {
            $t->foreignId('audit_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->timestamp('revoked_at')->nullable();
            $t->primary(['audit_id', 'user_id']);
        });
        Schema::create('findings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('audit_id')->constrained();
            $t->foreignId('company_id')->constrained();
            $t->string('name');
            $t->string('kind');
            $t->string('status')->default('abierto');
            $t->json('versions');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['findings', 'audit_readers', 'audits', 'incident_risks', 'incidents', 'action_commitments', 'action_origins', 'actions', 'risk_decisions', 'risk_assessments', 'risk_controls', 'risks', 'substitutions', 'minute_amendments', 'minute_signatures', 'committee_minutes', 'committee_votes', 'committee_topics', 'committee_meetings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
