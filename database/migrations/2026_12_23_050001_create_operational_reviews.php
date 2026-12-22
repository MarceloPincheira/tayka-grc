<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corrective_runs', function (Blueprint $t) {
            $t->foreignId('run_id')->primary()->constrained('control_measure_runs');
            $t->foreignId('action_id')->constrained('actions');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamp('created_at');
        });
        Schema::create('operational_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('author_id')->constrained('users');
            $t->string('kind', 32);
            $t->string('source', 30);
            $t->unsignedBigInteger('source_id');
            $t->foreignId('action_id')->nullable()->constrained('actions');
            $t->foreignId('version_id')->nullable()->constrained('document_versions');
            $t->date('next_on')->nullable();
            $t->text('details');
            $t->timestamp('created_at');
            $t->index(['source', 'source_id', 'kind']);
        });
        Schema::create('access_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->date('next_on');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });
        Schema::create('access_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained('access_campaigns');
            $t->foreignId('grant_id')->constrained('privilege_requests');
            $t->foreignId('user_id')->constrained();
            $t->jsonb('snapshot');
            $t->string('decision')->nullable();
            $t->text('reason')->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('users');
            $t->timestamp('decided_at')->nullable();
            $t->timestamp('checked_at')->nullable();
            $t->foreignId('checked_by')->nullable()->constrained('users');
            $t->unique(['campaign_id', 'grant_id']);
        });
        Schema::create('answer_proposals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('answer_id')->constrained('diligence_answers');
            $t->text('proposal');
            $t->text('sources');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['answer_proposals', 'access_checks', 'access_campaigns', 'operational_events', 'corrective_runs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
