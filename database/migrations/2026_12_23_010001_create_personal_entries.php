<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('ref', 120);
            $table->text('payload');
            $table->timestamps();
            $table->unique(['user_id', 'kind', 'ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_entries');
    }
};
