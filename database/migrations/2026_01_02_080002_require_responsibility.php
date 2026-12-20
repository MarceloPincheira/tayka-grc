<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Se mantiene la obligatoriedad de las responsabilidades que antes exigían una cuenta.
    private const TABLES = [
        'risks', 'control_assessments', 'contracts', 'actions', 'legal_obligations',
        'evidence_schedules', 'evidence_requests', 'diligence_library',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE $table ADD CONSTRAINT {$table}_required_owner CHECK (owner_id IS NOT NULL OR owner_position_id IS NOT NULL)");
        }
        DB::statement('CREATE INDEX assignments_holder_lookup ON assignments(company_id, position_id, starts_at, ends_at)');
        DB::statement('CREATE INDEX assignments_person_lookup ON assignments(person_id, company_id, position_id)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX assignments_person_lookup');
        DB::statement('DROP INDEX assignments_holder_lookup');
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE $table DROP CONSTRAINT {$table}_required_owner");
        }
    }
};
