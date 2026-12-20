<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evidence_schedules', function (Blueprint $table) {
            $table->foreignId('requested_by')->nullable()->constrained('users');
            $table->string('paused_reason')->nullable();
        });
        // El responsable de entregar la evidencia no necesariamente programó la serie.
        DB::table('evidence_schedules')->whereNotNull('next_start')->whereNull('requested_by')
            ->update(['paused_reason' => 'legacy']);
    }

    public function down(): void
    {
        Schema::table('evidence_schedules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requested_by');
            $table->dropColumn('paused_reason');
        });
    }
};
