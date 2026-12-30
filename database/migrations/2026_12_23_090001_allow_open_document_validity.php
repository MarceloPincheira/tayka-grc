<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['document_versions', 'document_issues'] as $table) {
            Schema::table($table, fn (Blueprint $schema) => $schema->date('valid_until')->nullable()->change());
        }

        // El índice por presentación permite repetir filas si una de sus columnas es NULL.
        DB::statement('CREATE UNIQUE INDEX document_issues_open_per_presentation
            ON document_issues (version_id, format, status, label, valid_from, logo_fingerprint)
            WHERE valid_until IS NULL');
    }

    public function down(): void
    {
        foreach (['document_versions', 'document_issues'] as $table) {
            if (DB::table($table)->whereNull('valid_until')->exists()) {
                throw new RuntimeException('Hay versiones o emisiones sin vencimiento. No se puede exigir una fecha final.');
            }
        }

        DB::statement('DROP INDEX document_issues_open_per_presentation');
        foreach (['document_versions', 'document_issues'] as $table) {
            Schema::table($table, fn (Blueprint $schema) => $schema->date('valid_until')->nullable(false)->change());
        }
    }
};
