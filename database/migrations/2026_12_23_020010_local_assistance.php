<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_rules', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained();
            $t->string('client');
            $t->jsonb('operations');
            $t->jsonb('classes');
            $t->primary(['user_id', 'client']);
        });
        Schema::create('local_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('client');
            $t->string('destination');
            $t->foreignId('user_id')->nullable()->constrained();
            $t->integer('session_version')->nullable();
            $t->jsonb('operations')->default('[]');
            $t->jsonb('classes')->default('[]');
            $t->string('code', 48)->unique();
            $t->string('verifier', 64)->nullable()->unique();
            $t->string('digest', 64)->nullable()->unique();
            $t->timestampTz('expires_at');
            $t->timestampTz('revoked_at')->nullable();
            $t->timestampsTz();
        });
        Schema::create('local_fragments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('local_sessions');
            $t->string('type');
            $t->unsignedBigInteger('source_id');
            $t->string('revision');
            $t->text('fragment');
            $t->timestampTz('created_at');
            $t->timestampTz('sent_at')->nullable();
            $t->timestampTz('cancelled_at')->nullable();
        });
        Schema::create('local_proposals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('local_sessions');
            $t->foreignId('company_id')->constrained();
            $t->string('type');
            $t->unsignedBigInteger('target_id')->nullable();
            $t->jsonb('sources');
            $t->text('suggestion');
            $t->string('state')->default('pending');
            $t->integer('revision')->default(1);
            $t->timestampsTz();
        });
    }

    public function down(): void
    {
        foreach (['local_proposals', 'local_fragments', 'local_sessions', 'local_rules'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
