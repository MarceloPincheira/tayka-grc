<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('control_measures', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('procedure');
            $table->jsonb('steps');
            $table->foreignId('owner_position_id')->constrained('positions');
            $table->unsignedInteger('interval_days');
            $table->date('first_due_on');
            $table->timestampTz('created_at');
        });
        Schema::create('control_measure_decisions', function (Blueprint $table) {
            $table->foreignId('measure_id')->constrained('control_measures');
            $table->foreignId('decision_id')->constrained('control_decisions');
            $table->primary(['measure_id', 'decision_id']);
            $table->index('decision_id');
        });
        Schema::create('control_measure_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measure_id');
            $table->foreignId('decision_id');
            $table->foreign(['measure_id', 'decision_id'])->references(['measure_id', 'decision_id'])->on('control_measure_decisions');
            $table->index(['decision_id', 'measure_id']);
            $table->foreignId('version_id')->constrained('document_versions');
            $table->date('performed_on');
            $table->jsonb('results');
            $table->text('notes');
            $table->foreignId('author_id')->constrained('users');
            $table->timestampTz('created_at');
            $table->boolean('approved')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users');
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('comment')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('control_measure_runs');
        Schema::dropIfExists('control_measure_decisions');
        Schema::dropIfExists('control_measures');
    }
};
