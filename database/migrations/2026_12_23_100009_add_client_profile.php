<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('legal_name', 180)->nullable();
            $table->string('tax_id', 64)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('contact_name', 180)->nullable();
            $table->string('contact_email', 254)->nullable();
            $table->string('contact_phone', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->dropColumn([
            'legal_name', 'tax_id', 'country', 'contact_name', 'contact_email', 'contact_phone',
        ]));
    }
};
