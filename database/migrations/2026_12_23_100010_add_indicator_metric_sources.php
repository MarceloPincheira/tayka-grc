<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indicators', fn (Blueprint $table) => $table->string('metric', 32)->nullable());
        Schema::table('measurements', function (Blueprint $table) {
            $table->string('metric', 32)->nullable();
            $table->date('period_from')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('measurements', fn (Blueprint $table) => $table->dropColumn(['metric', 'period_from']));
        Schema::table('indicators', fn (Blueprint $table) => $table->dropColumn('metric'));
    }
};
