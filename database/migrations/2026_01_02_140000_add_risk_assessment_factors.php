<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_assessments', function (Blueprint $table) {
            $table->double('score')->change();
            $table->json('factors')->nullable();
            $table->foreignId('baseline_id')->nullable()->constrained('risk_assessments');
        });
    }

    public function down(): void
    {
        if (DB::table('risk_assessments')->whereNotNull('factors')->orWhereNotNull('baseline_id')
            ->orWhereRaw('score <> trunc(score)')->exists()) {
            throw new RuntimeException('La reversión perdería factores, referencias o puntajes de evaluaciones guiadas.');
        }
        Schema::table('risk_assessments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('baseline_id');
            $table->dropColumn('factors');
            $table->unsignedInteger('score')->change();
        });
    }
};
