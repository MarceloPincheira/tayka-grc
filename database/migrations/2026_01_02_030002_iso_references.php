<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_id')->unique()->constrained('control_editions')->restrictOnDelete();
            $table->text('section');
            $table->text('statement');
            $table->smallInteger('page');
            $table->smallInteger('end_page');
            $table->text('guide_title')->nullable();
            $table->text('purpose')->nullable();
            $table->text('guidance')->nullable();
            $table->text('additional')->nullable();
            $table->smallInteger('guide_page')->nullable();
            $table->smallInteger('guide_end_page')->nullable();
            $table->char('sha27001', 64);
            $table->char('sha27002', 64);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_references');
    }
};
