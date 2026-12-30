<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intake_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('company_id')->constrained();
            $t->text('rows')->nullable();
            $t->integer('revision')->default(1);
            $t->timestampsTz();
        });
        Schema::create('intake_sources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('intake_batches');
            $t->text('path');
            $t->string('object_key')->unique();
            $t->string('sha256', 64);
            $t->string('format');
            $t->string('status')->default('queued');
            $t->text('details')->nullable();
            $t->timestampsTz();
        });
        Schema::create('intake_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('name');
            $t->jsonb('ranges');
            $t->timestampsTz();
        });
        Schema::create('intake_effects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('intake_batches');
            $t->foreignId('company_id')->constrained();
            $t->integer('row_number');
            $t->string('module');
            $t->string('identity', 64);
            $t->string('signature', 64);
            $t->unsignedBigInteger('record_id');
            $t->text('snapshot');
            $t->timestampTz('created_at');
            $t->timestampTz('undone_at')->nullable();
            $t->index(['company_id', 'module', 'identity']);
        });
    }

    public function down(): void
    {
        foreach (['intake_effects', 'intake_templates', 'intake_sources', 'intake_batches'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
