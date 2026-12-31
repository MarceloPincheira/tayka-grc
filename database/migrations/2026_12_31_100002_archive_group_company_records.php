<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_company_archives', function (Blueprint $table) {
            $table->unsignedBigInteger('original_id')->primary();
            $table->jsonb('snapshot');
            $table->timestampTz('archived_at')->useCurrent();
        });
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tayka_changes AFTER INSERT OR UPDATE OR DELETE ON public.group_company_archives
                FOR EACH ROW EXECUTE FUNCTION public.tayka_capture_change();
            CREATE TRIGGER tayka_truncate AFTER TRUNCATE ON public.group_company_archives
                FOR EACH STATEMENT EXECUTE FUNCTION public.tayka_capture_change();
        SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE public.group_company_archives IN ACCESS EXCLUSIVE MODE');
        if (DB::table('group_company_archives')->exists()) {
            throw new RuntimeException('Conserva las fichas archivadas mediante una migración de continuidad.');
        }
        Schema::dropIfExists('group_company_archives');
    }
};
