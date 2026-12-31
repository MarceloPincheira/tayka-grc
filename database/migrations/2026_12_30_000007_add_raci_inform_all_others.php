<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INVENTORY = ['assets', 'processes', 'suppliers'];

    private const EXPLICIT = <<<'SQL'
        (num_nonnulls(responsible_id, accountable_id, consulted_id, informed_id),
         num_nonnulls(responsible_position_id, accountable_position_id, consulted_position_id, informed_position_id))
        IN ((4, 0), (0, 4))
    SQL;

    public function up(): void
    {
        foreach (self::INVENTORY as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->boolean('inform_all_others')->default(false);
            });
            DB::statement("ALTER TABLE {$name} ADD CONSTRAINT {$name}_informed_mode CHECK (NOT inform_all_others OR informed_position_id IS NULL)");
        }
        Schema::table('raci', function (Blueprint $table) {
            $table->boolean('inform_all_others')->default(false);
            $table->jsonb('informed_snapshot')->nullable();
        });
        $explicit = self::EXPLICIT;
        DB::statement('ALTER TABLE raci DROP CONSTRAINT raci_one_source');
        DB::statement(<<<SQL
            ALTER TABLE raci ADD CONSTRAINT raci_one_source CHECK (
                (NOT inform_all_others AND informed_snapshot IS NULL AND ($explicit))
                OR (inform_all_others AND informed_position_id IS NULL
                    AND num_nonnulls(responsible_id, accountable_id, consulted_id, informed_id) = 0
                    AND num_nonnulls(responsible_position_id, accountable_position_id, consulted_position_id) = 3
                    AND ((ends_at IS NULL AND informed_snapshot IS NULL)
                        OR (ends_at IS NOT NULL AND informed_snapshot IS NOT NULL AND jsonb_typeof(informed_snapshot) = 'array')))
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE assets, processes, suppliers, raci IN ACCESS EXCLUSIVE MODE');
        foreach ([...self::INVENTORY, 'raci'] as $name) {
            if (DB::table($name)->where('inform_all_others', true)->exists()) {
                throw new RuntimeException('La reversión perdería reglas de información o versiones históricas de la matriz RACI.');
            }
        }
        DB::statement('ALTER TABLE raci DROP CONSTRAINT raci_one_source');
        DB::statement('ALTER TABLE raci ADD CONSTRAINT raci_one_source CHECK ('.self::EXPLICIT.')');
        Schema::table('raci', function (Blueprint $table) {
            $table->dropColumn(['inform_all_others', 'informed_snapshot']);
        });
        foreach (self::INVENTORY as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('inform_all_others');
            });
        }
    }
};
