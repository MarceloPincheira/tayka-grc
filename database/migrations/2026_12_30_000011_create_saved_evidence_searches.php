<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_evidence_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('criteria');
            $table->text('reference');
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER tayka_changes AFTER INSERT OR UPDATE OR DELETE ON public.saved_evidence_searches
                FOR EACH ROW EXECUTE FUNCTION public.tayka_capture_change();
            CREATE TRIGGER tayka_truncate AFTER TRUNCATE ON public.saved_evidence_searches
                FOR EACH STATEMENT EXECUTE FUNCTION public.tayka_capture_change();
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_evidence_searches');
    }
};
