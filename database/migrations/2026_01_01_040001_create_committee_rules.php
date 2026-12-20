<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_rules', function (Blueprint $table) {
            $table->string('origin_type')->primary();
            $table->unsignedSmallInteger('quorum');
            $table->unsignedSmallInteger('majority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_rules');
    }
};
