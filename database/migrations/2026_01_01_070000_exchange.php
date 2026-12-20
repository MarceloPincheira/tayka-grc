<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actions', function (Blueprint $table) {
            $table->string('corporate_code', 100)->nullable()->unique();
        });
        Schema::create('exchange_local_codes', function (Blueprint $table) {
            $table->foreignId('action_id')->constrained();
            $table->string('code', 100);
            $table->primary(['action_id', 'code']);
        });
        Schema::create('exchange_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('name');
            $table->jsonb('columns');
            $table->timestampsTz();
            $table->unique(['company_id', 'name']);
        });
        Schema::create('exchange_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('template_id')->constrained('exchange_templates');
            $table->string('checksum', 64);
            $table->jsonb('rows');
            $table->timestampTz('reverted_at')->nullable();
            $table->timestampsTz();
            $table->unique(['template_id', 'user_id', 'checksum']);
        });
        Schema::create('exchange_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('exchange_batches');
            // El historial de una creación revertida debe sobrevivir al registro.
            $table->unsignedBigInteger('action_id');
            $table->jsonb('before')->nullable();
            $table->jsonb('after');
            $table->timestampTz('created_at');
            $table->string('outcome')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['exchange_changes', 'exchange_batches', 'exchange_templates', 'exchange_local_codes'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('actions', fn (Blueprint $table) => $table->dropColumn('corporate_code'));
    }
};
