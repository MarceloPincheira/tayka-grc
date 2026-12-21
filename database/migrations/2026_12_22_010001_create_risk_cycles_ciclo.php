<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('name');
            $table->string('method');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('review_on');
            $table->smallInteger('threshold');
            $table->text('criteria');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestampTz('closed_at')->nullable();
            $table->jsonb('snapshot')->nullable();
            $table->timestampsTz();
            $table->index(['company_id', 'review_on']);
        });

        Schema::create('risk_cycle_items', function (Blueprint $table) {
            $table->foreignId('cycle_id')->constrained('risk_cycles');
            $table->foreignId('risk_id')->constrained();
            $table->primary(['cycle_id', 'risk_id']);
            $table->foreignId('inherent_id')->nullable()->constrained('risk_assessments');
            $table->foreignId('residual_id')->nullable()->constrained('risk_assessments');
            $table->string('strategy')->nullable();
            $table->text('justification')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestampTz('reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_cycle_items');
        Schema::dropIfExists('risk_cycles');
    }
};
