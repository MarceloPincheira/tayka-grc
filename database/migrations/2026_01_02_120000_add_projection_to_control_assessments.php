<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('control_assessments', function (Blueprint $table) {
            $table->smallInteger('projected_level')->nullable();
            $table->text('projected_reason')->nullable();
            $table->text('target_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('control_assessments', fn (Blueprint $table) => $table->dropColumn(['projected_level', 'projected_reason', 'target_reason']));
    }
};
