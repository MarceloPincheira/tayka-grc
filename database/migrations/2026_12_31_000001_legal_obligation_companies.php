<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_obligations', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->index()->constrained();
            $table->uuid('batch_id')->nullable();
            $table->timestampTz('withdrawn_at')->nullable();
            $table->unique(['batch_id', 'company_id']);
        });
        DB::statement('ALTER TABLE legal_obligations ALTER COLUMN decision_id DROP NOT NULL,
            ADD CONSTRAINT legal_target CHECK (decision_id IS NOT NULL OR company_id IS NOT NULL)');
    }

    public function down(): void
    {
        if (DB::table('legal_obligations')->whereNull('decision_id')->orWhereNotNull('batch_id')->exists()) {
            throw new RuntimeException('Hay obligaciones por empresa. Revisa sus vínculos antes de revertir la migración.');
        }
        DB::statement('ALTER TABLE legal_obligations DROP CONSTRAINT legal_target, ALTER COLUMN decision_id SET NOT NULL');
        Schema::table('legal_obligations', function (Blueprint $table) {
            $table->dropColumn(['company_id', 'batch_id', 'withdrawn_at']);
        });
    }
};
