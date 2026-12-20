<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['areas', 'positions', 'functions'] as $catalog) {
            Schema::table($catalog, function (Blueprint $table) {
                $table->text('description')->nullable();
                $table->unsignedInteger('revision')->default(1);
            });
        }
    }

    public function down(): void
    {
        foreach (['areas', 'positions', 'functions'] as $catalog) {
            Schema::table($catalog, function (Blueprint $table) {
                $table->dropColumn(['description', 'revision']);
            });
        }
    }
};
