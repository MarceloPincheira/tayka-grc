<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->enum('classification', ['public', 'internal', 'confidential', 'restricted'])->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('document_versions')->whereNotNull('classification')->exists()) {
            throw new RuntimeException('Existen versiones clasificadas. Conserva su historial documental.');
        }
        Schema::table('document_versions', fn (Blueprint $table) => $table->dropColumn('classification'));
    }
};
