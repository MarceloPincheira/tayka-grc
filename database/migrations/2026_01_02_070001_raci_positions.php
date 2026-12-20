<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ROLES = ['responsible', 'accountable', 'consulted', 'informed'];

    public function up(): void
    {
        Schema::table('raci', function (Blueprint $table) {
            foreach (self::ROLES as $role) {
                $table->foreignId($role.'_id')->nullable()->change();
                $table->foreignId($role.'_position_id')->nullable()->constrained('positions')->restrictOnDelete();
            }
        });
        DB::statement('ALTER TABLE raci ADD CONSTRAINT raci_one_source CHECK (
            (num_nonnulls(responsible_id, accountable_id, consulted_id, informed_id),
             num_nonnulls(responsible_position_id, accountable_position_id, consulted_position_id, informed_position_id))
            IN ((4, 0), (0, 4)))');
    }

    public function down(): void
    {
        if (DB::table('raci')->whereNotNull('responsible_position_id')->exists()) {
            throw new RuntimeException('La reversión perdería responsabilidades RACI por cargo.');
        }
        DB::statement('ALTER TABLE raci DROP CONSTRAINT raci_one_source');
        Schema::table('raci', function (Blueprint $table) {
            foreach (self::ROLES as $role) {
                $table->dropConstrainedForeignId($role.'_position_id');
                $table->foreignId($role.'_id')->nullable(false)->change();
            }
        });
    }
};
