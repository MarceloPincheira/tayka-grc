<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->string('source_note', 500)->nullable();
            $table->boolean('organization_wide')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('document_versions', fn (Blueprint $table) => $table->dropColumn(['source_note', 'organization_wide']));
    }
};
