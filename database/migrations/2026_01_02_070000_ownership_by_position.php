<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // No se infiere el cargo a partir de una persona. Puede ejercer varios o haber cambiado de filial.
    private const TABLES = [
        'assets', 'risks', 'services', 'processes', 'control_decisions', 'control_assessments',
        'contracts', 'actions', 'legal_obligations', 'evidence_schedules', 'evidence_requests',
        'diligence_answers', 'diligence_library',
    ];

    private const REQUIRED_USER = [
        'risks', 'control_assessments', 'contracts', 'actions', 'legal_obligations',
        'evidence_schedules', 'evidence_requests', 'diligence_library',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                if ($name === 'assets') {
                    $table->foreignId('custodian_position_id')->nullable()->constrained('positions')->restrictOnDelete();
                }
                $table->foreignId('owner_position_id')->nullable()->constrained('positions')->restrictOnDelete();
                if (in_array($name, self::REQUIRED_USER, true)) {
                    $table->foreignId('owner_id')->nullable()->change();
                }
            });
            DB::statement("ALTER TABLE $name ADD CONSTRAINT {$name}_one_owner CHECK (owner_id IS NULL OR owner_position_id IS NULL)");
        }
        DB::statement('ALTER TABLE assets ADD CONSTRAINT assets_one_custodian CHECK (custodian_id IS NULL OR custodian_position_id IS NULL)');
    }

    public function down(): void
    {
        if (DB::table('assets')->whereNotNull('custodian_position_id')->exists()) {
            throw new RuntimeException('La reversión perdería cargos de custodia.');
        }
        foreach (self::TABLES as $name) {
            if (DB::table($name)->whereNotNull('owner_position_id')->exists()) {
                throw new RuntimeException('La reversión perdería cargos propietarios. Conserva el historial y utiliza una migración de continuidad.');
            }
        }
        DB::statement('ALTER TABLE assets DROP CONSTRAINT assets_one_custodian');
        Schema::table('assets', fn (Blueprint $table) => $table->dropConstrainedForeignId('custodian_position_id'));
        foreach (self::TABLES as $name) {
            DB::statement("ALTER TABLE $name DROP CONSTRAINT {$name}_one_owner");
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropConstrainedForeignId('owner_position_id');
                if (in_array($name, self::REQUIRED_USER, true)) {
                    $table->foreignId('owner_id')->nullable(false)->change();
                }
            });
        }
    }
};
