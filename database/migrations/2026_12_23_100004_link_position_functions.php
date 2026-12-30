<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('position_functions', function (Blueprint $table) {
            $table->foreignId('position_id')->constrained();
            $table->foreignId('function_id')->constrained();
            $table->primary(['position_id', 'function_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('position_functions');
    }
};
