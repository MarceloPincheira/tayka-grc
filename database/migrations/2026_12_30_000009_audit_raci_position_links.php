<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            DROP FUNCTION IF EXISTS public.tayka_safe_value_v2(text, text, jsonb);
            ALTER FUNCTION public.tayka_safe_value(text, text, jsonb) RENAME TO tayka_safe_value_v2;
            CREATE FUNCTION public.tayka_safe_value(table_name text, column_name text, val jsonb) RETURNS boolean
            LANGUAGE sql IMMUTABLE SET search_path = pg_catalog AS $$
                SELECT CASE
                    WHEN table_name = 'raci_position_links' AND column_name = 'role'
                        THEN val IS NULL OR val IN ('"C"'::jsonb, '"I"'::jsonb, '"X"'::jsonb)
                    WHEN (table_name = 'raci_position_links' AND column_name IN ('asset_id','process_id','supplier_id','raci_id'))
                      OR (table_name = 'raci' AND column_name IN ('responsible_position_id','accountable_position_id','consulted_position_id','informed_position_id'))
                        THEN val IS NULL OR val = 'null'::jsonb OR jsonb_typeof(val) = 'number'
                    ELSE public.tayka_safe_value_v2(table_name, column_name, val)
                END;
            $$;
            CREATE OR REPLACE TRIGGER tayka_changes AFTER INSERT OR UPDATE OR DELETE ON public.raci_position_links
                FOR EACH ROW EXECUTE FUNCTION public.tayka_capture_change();
            CREATE OR REPLACE TRIGGER tayka_truncate AFTER TRUNCATE ON public.raci_position_links
                FOR EACH STATEMENT EXECUTE FUNCTION public.tayka_capture_change();
        SQL);
    }

    public function down(): void
    {
        // Mantener la captura de eventos hasta que desaparezca la tabla de vínculos.
        DB::unprepared(<<<'SQL'
            DROP FUNCTION public.tayka_safe_value(text, text, jsonb);
            ALTER FUNCTION public.tayka_safe_value_v2(text, text, jsonb) RENAME TO tayka_safe_value;
        SQL);
    }
};
