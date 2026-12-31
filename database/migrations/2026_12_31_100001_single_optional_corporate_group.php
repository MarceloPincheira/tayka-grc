<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE corporate_groups
            ALTER COLUMN name DROP NOT NULL,
            ADD CONSTRAINT corporate_groups_singleton CHECK (id = 1),
            ADD CONSTRAINT corporate_groups_identity CHECK (
                (name IS NULL AND registration_company_id IS NULL)
                OR (name IS NOT NULL AND btrim(name) <> '')
            )");
    }

    public function down(): void
    {
        if (DB::table('corporate_groups')->whereNull('name')->exists()) {
            throw new RuntimeException('La reversión perdería la revisión del grupo desactivado. Conserva el historial y utiliza una migración de continuidad.');
        }

        DB::statement('ALTER TABLE corporate_groups
            DROP CONSTRAINT corporate_groups_identity,
            DROP CONSTRAINT corporate_groups_singleton,
            ALTER COLUMN name SET NOT NULL');
    }
};
