<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_codings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('prefix', 6)->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        DB::statement('create unique index asset_codings_name_unique on asset_codings (lower(name))');
        $now = now();
        DB::table('asset_codings')->insert([
            ['name' => 'Información', 'prefix' => 'INF', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Sistema', 'prefix' => 'SIS', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_codings');
    }
};
