<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['arranque', 'tecnico', 'oficial', 'comite'] as $role) {
            DB::table('roles')->insert(['name' => $role, 'guard_name' => 'web']);
        }

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('country');
            $table->timestamps();
        });
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact')->nullable();
            $table->timestampTz('terminated_at')->nullable();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('person_id')->nullable()->unique()->constrained('people');
            $table->boolean('active')->default(true);
            $table->integer('session_version')->default(0);
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('review_due_since')->nullable();
        });
        Schema::create('employments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people');
            $table->foreignId('company_id')->constrained();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
        });
        DB::statement('create unique index active_employment on employments(person_id) where ends_at is null');

        foreach (['areas', 'positions', 'functions'] as $catalog) {
            Schema::create($catalog, function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
            });
        }
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people');
            $table->foreignId('area_id')->constrained();
            $table->foreignId('position_id')->constrained();
            $table->foreignId('function_id')->constrained();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->foreignId('replaces_id')->nullable()->constrained('assignments');
        });

        Schema::create('privilege_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->unsignedBigInteger('committee_id')->nullable();
            $table->string('resource');
            $table->string('action');
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->foreignId('company_id')->nullable()->constrained();
            $table->string('status');
            $table->text('reason');
            $table->text('slack_url')->nullable();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->timestampTz('granted_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'resource', 'status']);
        });

        Schema::create('raci', function (Blueprint $table) {
            $table->id();
            $table->string('activity');
            $table->string('type');
            $table->unsignedBigInteger('resource_id');
            $table->foreignId('responsible_id')->constrained('people');
            $table->foreignId('accountable_id')->constrained('people');
            $table->foreignId('consulted_id')->constrained('people');
            $table->foreignId('informed_id')->constrained('people');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at')->nullable();
            $table->index(['type', 'resource_id']);
        });
        Schema::create('duties', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->string('severity');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->foreignId('primary_id')->constrained('users');
            $table->foreignId('substitute_id')->constrained('users');
            $table->foreignId('escalation_id')->constrained('users');
            $table->index(['service_id', 'severity', 'starts_at']);
        });
    }

    public function down(): void
    {
        foreach (['duties', 'raci', 'privilege_requests', 'assignments', 'areas', 'positions', 'functions', 'employments'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('person_id');
            $table->dropColumn(['active', 'session_version', 'expires_at', 'review_due_since']);
        });
        Schema::dropIfExists('people');
        Schema::dropIfExists('companies');
        DB::table('roles')->whereIn('name', ['arranque', 'tecnico', 'oficial', 'comite'])->delete();
    }
};
