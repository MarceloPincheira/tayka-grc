<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PARENTS = ['asset_id' => 'assets', 'process_id' => 'processes', 'supplier_id' => 'suppliers', 'raci_id' => 'raci'];

    public function up(): void
    {
        Schema::create('raci_position_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained('positions')->restrictOnDelete();
            $table->string('role', 1);
            foreach (self::PARENTS as $column => $parent) {
                $table->foreignId($column)->nullable()->constrained($parent)->cascadeOnDelete();
                $table->unique([$column, 'role', 'position_id']);
            }
            $table->index('position_id');
        });
        DB::statement(<<<'SQL'
            ALTER TABLE raci_position_links
                ADD CONSTRAINT raci_link_parent CHECK (num_nonnulls(asset_id, process_id, supplier_id, raci_id) = 1),
                ADD CONSTRAINT raci_link_role CHECK (role IN ('C','I','X'))
        SQL);
        $this->activityConstraint(true);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE raci, raci_position_links IN ACCESS EXCLUSIVE MODE');
        if (DB::table('raci_position_links')->exists() || DB::table('raci')->whereNotNull('responsible_position_id')
            ->where('inform_all_others', false)->whereNull('informed_position_id')->exists()) {
            throw new RuntimeException('La reversión perdería asignaciones o excepciones de RACI.');
        }
        $this->activityConstraint(false);
        Schema::drop('raci_position_links');
    }

    private function activityConstraint(bool $optional): void
    {
        $specific = $optional ? 'TRUE' : 'informed_position_id IS NOT NULL';
        DB::statement('ALTER TABLE raci DROP CONSTRAINT raci_one_source');
        DB::statement(<<<SQL
            ALTER TABLE raci ADD CONSTRAINT raci_one_source CHECK (
                (num_nonnulls(responsible_id, accountable_id, consulted_id, informed_id) = 4
                    AND num_nonnulls(responsible_position_id, accountable_position_id, consulted_position_id, informed_position_id) = 0
                    AND NOT inform_all_others AND informed_snapshot IS NULL)
                OR (num_nonnulls(responsible_id, accountable_id, consulted_id, informed_id) = 0
                    AND num_nonnulls(responsible_position_id, accountable_position_id, consulted_position_id) = 3
                    AND ((NOT inform_all_others AND informed_snapshot IS NULL AND ($specific))
                        OR (inform_all_others AND informed_position_id IS NULL AND (
                            (ends_at IS NULL AND informed_snapshot IS NULL)
                            OR (ends_at IS NOT NULL AND informed_snapshot IS NOT NULL AND jsonb_typeof(informed_snapshot) = 'array')
                        )))
                )
            )
        SQL);
    }
};
