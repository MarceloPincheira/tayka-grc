<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_transcriptions', function (Blueprint $table) {
            $table->text('editor_json')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('document_transcriptions', function (Blueprint $table) {
            $table->dropColumn('editor_json');
        });
    }
};
