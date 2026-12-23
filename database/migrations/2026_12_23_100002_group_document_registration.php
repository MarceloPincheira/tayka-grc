<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('corporate_groups', function (Blueprint $table) {
            $table->foreignId('registration_company_id')->nullable()->constrained('companies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('corporate_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registration_company_id');
        });
    }
};
