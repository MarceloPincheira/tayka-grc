<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            -- migrate:fresh vuelve a crear la función original y conserva las auxiliares de PostgreSQL.
            DROP FUNCTION IF EXISTS public.tayka_safe_value_v1(text, text, jsonb);
            ALTER FUNCTION public.tayka_safe_value(text, text, jsonb) RENAME TO tayka_safe_value_v1;
            CREATE FUNCTION public.tayka_safe_value(table_name text, column_name text, val jsonb) RETURNS boolean
            LANGUAGE sql IMMUTABLE SET search_path = pg_catalog AS $$
                SELECT CASE
                    WHEN table_name IN ('assets', 'processes', 'suppliers')
                        AND column_name IN ('custodian_position_id', 'consulted_position_id', 'informed_position_id')
                        THEN val IS NULL OR val = 'null'::jsonb OR jsonb_typeof(val) = 'number'
                    WHEN table_name IN ('assets', 'processes', 'suppliers', 'raci') AND column_name = 'inform_all_others'
                        THEN val IS NULL OR jsonb_typeof(val) = 'boolean'
                    ELSE public.tayka_safe_value_v1(table_name, column_name, val)
                END;
            $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP FUNCTION public.tayka_safe_value(text, text, jsonb);
            ALTER FUNCTION public.tayka_safe_value_v1(text, text, jsonb) RENAME TO tayka_safe_value;
        SQL);
    }
};
