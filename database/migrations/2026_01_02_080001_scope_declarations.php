<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('control_scopes', function (Blueprint $table) {
            $table->foreignId('declaration_id')->nullable();
            $table->foreign(['declaration_id', 'company_id'], 'scope_declared_company')
                ->references(['declaration_id', 'company_id'])->on('sgsi_declaration_companies')->restrictOnDelete();
            $table->index(['declaration_id', 'service', 'period_from', 'period_until'], 'scope_group_service');
        });
    }

    public function down(): void
    {
        if (DB::table('control_scopes')->whereNotNull('declaration_id')->exists()) {
            throw new RuntimeException('La reversión perdería el perímetro de las decisiones del grupo.');
        }
        Schema::table('control_scopes', function (Blueprint $table) {
            $table->dropForeign('scope_declared_company');
            $table->dropIndex('scope_group_service');
            $table->dropColumn('declaration_id');
        });
    }
};
