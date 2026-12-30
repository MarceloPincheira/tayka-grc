<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extension_proofs', function (Blueprint $t) {
            $t->id();
            $t->string('extension', 5);
            $t->char('sha256', 64);
            $t->longText('content');
            $t->timestamps();
        });

        foreach (['business_analyses', 'training_campaigns', 'change_requests', 'processing_activities'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->foreignId('company_id')->constrained();
                $t->foreignId('owner_position_id')->constrained('positions');
                $t->string('name');
                $t->unsignedInteger('version')->default(1);
                $t->timestamps();
                $t->index(['company_id', 'id']);
                if ($table === 'business_analyses') {
                    $t->foreignId('process_id')->constrained('processes');
                    $t->unique(['company_id', 'process_id']);
                }
                if ($table === 'change_requests') {
                    $t->string('status')->default('pendiente');
                    $t->timestamp('closed_at')->nullable();
                    $t->foreignId('closed_by')->nullable()->constrained('users');
                }
                if ($table === 'training_campaigns') {
                    $t->foreignId('author_id')->constrained('users');
                    $t->date('starts_on');
                    $t->date('due_on');
                    $t->text('objective');
                    $t->unsignedSmallInteger('minimum_score')->nullable();
                    $t->boolean('attendance_required');
                    $t->jsonb('areas');
                    $t->jsonb('positions');
                }
            });
        }

        foreach (['business_revisions' => 'business_analyses', 'change_versions' => 'change_requests', 'activity_versions' => 'processing_activities', 'training_materials' => 'training_campaigns'] as $table => $parent) {
            Schema::create($table, function (Blueprint $t) use ($parent) {
                $t->id();
                $t->foreignId('record_id')->constrained($parent);
                $t->unsignedInteger('version');
                $t->foreignId('author_id')->constrained('users');
                $t->jsonb('details');
                $t->timestamps();
                $t->unique(['record_id', 'version']);
            });
        }
        Schema::create('recovery_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained('business_analyses');
            $t->unsignedInteger('version');
            $t->foreign(['record_id', 'version'])->references(['record_id', 'version'])->on('business_revisions');
            $t->unsignedInteger('number');
            $t->foreignId('author_id')->constrained('users');
            $t->foreignId('owner_position_id')->constrained('positions');
            foreach (['activation', 'resources', 'temporary', 'recovery', 'return_steps'] as $field) {
                $t->text($field);
            }
            $t->foreignId('proof_id')->nullable()->constrained('extension_proofs');
            $t->timestamps();
            $t->unique(['record_id', 'number']);
        });
        Schema::create('recovery_exercises', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('recovery_plans');
            $t->foreignId('author_id')->constrained('users');
            $t->date('scheduled_on');
            $t->text('scenario');
            $t->text('participants')->nullable();
            $t->text('result')->nullable();
            $t->unsignedInteger('elapsed')->nullable();
            $t->unsignedInteger('loss')->nullable();
            $t->jsonb('actions')->nullable();
            $t->foreignId('proof_id')->nullable()->constrained('extension_proofs');
            $t->foreignId('closed_by')->nullable()->constrained('users');
            $t->timestamps();
        });
        Schema::create('training_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained('training_campaigns');
            $t->foreignId('person_id')->constrained('people');
            $t->timestamp('read_at')->nullable();
            $t->timestamp('attended_at')->nullable();
            $t->timestamp('passed_at')->nullable();
            $t->foreignId('proof_id')->nullable()->constrained('extension_proofs');
            $t->foreignId('recorded_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['campaign_id', 'person_id']);
        });
        Schema::create('training_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assignment_id')->constrained('training_assignments');
            $t->foreignId('material_id')->constrained('training_materials');
            $t->unsignedSmallInteger('score');
            $t->boolean('passed');
            $t->foreignId('author_id')->constrained('users');
            $t->foreignId('proof_id')->constrained('extension_proofs');
            $t->timestamps();
        });
        Schema::create('change_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('version_id')->constrained('change_versions');
            $t->foreignId('author_id')->constrained('users');
            $t->string('kind');
            $t->jsonb('details');
            $t->foreignId('proof_id')->nullable()->constrained('extension_proofs');
            $t->timestamps();
            $t->index(['version_id', 'kind']);
        });
        Schema::create('impact_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('version_id')->constrained('activity_versions');
            $t->foreignId('author_id')->constrained('users');
            $t->foreignId('owner_position_id')->constrained('positions');
            foreach (['risks', 'measures', 'residual', 'decision', 'reason'] as $field) {
                $t->text($field);
            }
            $t->timestamps();
        });
        Schema::create('retention_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('version_id')->constrained('activity_versions');
            $t->string('category');
            $t->date('starts_on');
            $t->date('due_on');
            $t->text('disposition');
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('retention_decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rule_id')->constrained('retention_rules');
            $t->foreignId('author_id')->constrained('users');
            $t->string('decision');
            $t->text('reason');
            $t->date('previous_due_on');
            $t->date('due_on')->nullable();
            $t->foreignId('proof_id')->constrained('extension_proofs');
            $t->timestamps();
        });
        foreach (['subject_requests', 'privacy_incidents'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->foreignId('company_id')->constrained('companies');
                $t->foreignId('author_id')->constrained('users');
                if ($table === 'subject_requests') {
                    $t->string('reference');
                    $t->string('right');
                    $t->date('received_on');
                    $t->date('due_on');
                    $t->foreignId('owner_position_id')->constrained('positions');
                    $t->text('resolution')->nullable();
                    $t->text('reason')->nullable();
                    $t->date('delivered_on')->nullable();
                    $t->foreignId('responded_by')->nullable()->constrained('users');
                    $t->foreignId('proof_id')->nullable()->constrained('extension_proofs');
                    $t->unique(['company_id', 'reference']);
                } else {
                    $t->foreignId('incident_id')->constrained('incidents');
                    $t->jsonb('categories');
                    $t->text('impact');
                    $t->text('measures');
                    $t->string('notification');
                    $t->text('reason');
                    $t->foreignId('proof_id')->constrained('extension_proofs');
                }
                $t->timestamps();
            });
            Schema::create($table.'_activities', function (Blueprint $t) use ($table) {
                $t->foreignId('case_id')->constrained($table);
                $t->foreignId('activity_id')->constrained('processing_activities');
                $t->primary(['case_id', 'activity_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['privacy_incidents_activities', 'subject_requests_activities', 'privacy_incidents', 'subject_requests', 'retention_decisions', 'retention_rules', 'impact_assessments', 'change_events', 'training_attempts', 'training_assignments', 'recovery_exercises', 'recovery_plans', 'training_materials', 'activity_versions', 'change_versions', 'business_revisions', 'processing_activities', 'change_requests', 'training_campaigns', 'business_analyses', 'extension_proofs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
