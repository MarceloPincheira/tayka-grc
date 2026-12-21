<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATE = ['version_id', 'format', 'status', 'label', 'valid_from', 'valid_until'];

    public function up(): void
    {
        Schema::table('document_issues', function (Blueprint $table) {
            $table->string('logo_fingerprint', 64)->default('');
            $table->dropUnique('document_issues_per_state');
            $table->unique([...self::STATE, 'logo_fingerprint'], 'document_issues_per_presentation');
        });
    }

    public function down(): void
    {
        if (DB::table('document_issues')->where('logo_fingerprint', '<>', '')->exists()) {
            throw new RuntimeException('Hay emisiones con logo. Conserva la distinción entre presentaciones.');
        }

        Schema::table('document_issues', function (Blueprint $table) {
            $table->dropUnique('document_issues_per_presentation');
            $table->unique(self::STATE, 'document_issues_per_state');
            $table->dropColumn('logo_fingerprint');
        });
    }
};
