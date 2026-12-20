<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            // No inferir la empresa de una asignación histórica a partir de la contratante.
            $table->foreignId('company_id')->nullable()->constrained();
            $table->index(['company_id', 'area_id', 'position_id', 'function_id']);
        });
        DB::statement('ALTER TABLE assignments ADD CONSTRAINT company_required CHECK (company_id IS NOT NULL OR ends_at IS NOT NULL) NOT VALID');
        DB::statement('ALTER TABLE assignments ADD CONSTRAINT valid_period CHECK (ends_at IS NULL OR ends_at >= starts_at) NOT VALID');
        DB::statement('CREATE UNIQUE INDEX active_raci ON raci(type,resource_id,activity) WHERE ends_at IS NULL');
        DB::statement('ALTER TABLE duties ADD CONSTRAINT valid_shift CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE duties DROP CONSTRAINT valid_shift');
        DB::statement('DROP INDEX active_raci');
        DB::statement('ALTER TABLE assignments DROP CONSTRAINT valid_period, DROP CONSTRAINT company_required');
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'area_id', 'position_id', 'function_id']);
            $table->dropConstrainedForeignId('company_id');
        });
    }
};
