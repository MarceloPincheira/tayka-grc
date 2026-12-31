<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evidence_texts', function (Blueprint $table) {
            $table->foreignId('version_id')->primary()->constrained('document_versions');
            $table->string('source_sha256', 64);
            $table->foreignId('actor_id')->constrained('users');
            $table->integer('attempt');
            $table->integer('revision')->default(0);
            $table->string('status', 16);
            $table->text('pages')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestampsTz();
        });
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tayka_changes AFTER INSERT OR UPDATE OR DELETE ON public.evidence_texts
                FOR EACH ROW EXECUTE FUNCTION public.tayka_capture_change();
            CREATE TRIGGER tayka_truncate AFTER TRUNCATE ON public.evidence_texts
                FOR EACH STATEMENT EXECUTE FUNCTION public.tayka_capture_change();
        SQL);
    }

    public function down(): void
    {
        if (DB::table('evidence_texts')->whereNotNull('reviewed_at')->exists()) {
            throw new RuntimeException('Conserva las revisiones de evidencias mediante una migración de continuidad.');
        }
        Schema::dropIfExists('evidence_texts');
    }
};
