<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $table->string('method')->default('simple');
            $table->foreignId('asset_id')->nullable()->change();
            $table->foreignId('process_id')->nullable()->constrained();
        });
        DB::statement(<<<'SQL'
            ALTER TABLE risks ADD CONSTRAINT risks_method_origin CHECK (
                (method IN ('simple', 'asset') AND asset_id IS NOT NULL AND process_id IS NULL)
                OR (method = 'process' AND process_id IS NOT NULL AND asset_id IS NULL)
            )
        SQL);
    }

    public function down(): void
    {
        if (DB::table('risks')->where('method', '!=', 'simple')->exists()) {
            throw new RuntimeException('La reversión perdería el método o el origen de escenarios guiados.');
        }
        DB::statement('ALTER TABLE risks DROP CONSTRAINT risks_method_origin');
        Schema::table('risks', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable(false)->change();
            $table->dropConstrainedForeignId('process_id');
            $table->dropColumn('method');
        });
    }
};
