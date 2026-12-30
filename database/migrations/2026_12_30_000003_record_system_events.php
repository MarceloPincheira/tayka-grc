<?php

use App\Support\Services\SystemEventCoverage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared((string) file_get_contents(database_path('sql/system-events.sql')));
        foreach (SystemEventCoverage::tables() as $name) {
            $table = '"'.str_replace('"', '""', $name).'"';
            DB::unprepared("CREATE TRIGGER tayka_changes AFTER INSERT OR UPDATE OR DELETE ON public.$table
                FOR EACH ROW EXECUTE FUNCTION public.tayka_capture_change();
                CREATE TRIGGER tayka_truncate AFTER TRUNCATE ON public.$table
                FOR EACH STATEMENT EXECUTE FUNCTION public.tayka_capture_change();");
        }
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE public.system_events IN ACCESS EXCLUSIVE MODE');
        if (DB::table('system_events')->exists()) {
            throw new RuntimeException('La reversión eliminaría evidencia de auditoría. Conserva el historial y la versión compatible.');
        }
        DB::unprepared('DROP FUNCTION public.tayka_capture_change() CASCADE;
            DROP FUNCTION public.tayka_safe_value(text,text,jsonb);
            DROP FUNCTION public.tayka_append_event(text,text,text,text,text,jsonb);
            DROP TABLE public.system_events;
            DROP FUNCTION public.tayka_immutable();');
    }
};
