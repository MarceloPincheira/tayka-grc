<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_logos', function (Blueprint $table) {
            $table->smallInteger('id')->primary();
            $table->text('image')->nullable();
            $table->smallInteger('pixel_width')->nullable();
            $table->smallInteger('pixel_height')->nullable();
            $table->string('alignment', 6)->default('left');
            $table->smallInteger('width')->default(160);
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
        });

        // La misma fila serializa la primera carga, los cambios y la retirada del logo.
        DB::statement('ALTER TABLE group_logos ADD CONSTRAINT group_logos_singleton CHECK (id = 1)');
        DB::table('group_logos')->insert(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('group_logos');
    }
};
