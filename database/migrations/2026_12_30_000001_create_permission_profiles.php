<?php

use App\Identity\Actions\PermissionProfiles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_profiles', function (Blueprint $t) {
            $t->id();
            $t->string('code')->nullable()->unique();
            $t->string('normalized_name')->unique();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestampTz('created_at');
            $t->timestampTz('retired_at')->nullable();
        });
        Schema::create('permission_profile_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('profile_id')->constrained('permission_profiles');
            $t->integer('number');
            $t->string('name');
            $t->text('description');
            $t->integer('edition');
            $t->integer('revision')->default(1);
            $t->string('status');
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->foreignId('published_by')->nullable()->constrained('users');
            $t->timestampTz('created_at');
            $t->timestampTz('published_at')->nullable();
            $t->unique(['profile_id', 'number']);
        });
        DB::statement("CREATE UNIQUE INDEX profile_open_versions ON permission_profile_versions (profile_id, status) WHERE status IN ('draft', 'published')");
        Schema::create('permission_profile_items', function (Blueprint $t) {
            $t->foreignId('profile_version_id')->constrained('permission_profile_versions');
            $t->string('code');
            $t->primary(['profile_version_id', 'code']);
        });
        Schema::table('privilege_requests', function (Blueprint $t) {
            $t->foreignId('profile_version_id')->nullable()->constrained('permission_profile_versions');
            $t->string('permission_code')->nullable();
            $t->string('scope_kind', 1)->nullable();
            $t->string('scope_type')->nullable();
            $t->foreignId('supersedes_id')->nullable()->constrained('privilege_requests');
            $t->foreignId('withdraws_id')->nullable()->constrained('privilege_requests');
            $t->timestampTz('replaced_at')->nullable();
            $t->string('proposal_hash')->nullable();
            $t->index(['user_id', 'status', 'starts_at']);
            $t->index(['profile_version_id', 'status']);
        });
        DB::statement("ALTER TABLE privilege_requests ADD CONSTRAINT valid_grant_source CHECK (
            (resource = 'profile') = (profile_version_id IS NOT NULL)
            AND (resource = 'permission') = (permission_code IS NOT NULL)
            AND (resource = 'withdrawal') = (withdraws_id IS NOT NULL)
            AND (resource NOT IN ('profile','permission','auditor') OR (
                action = 'grant' AND scope_kind IS NOT NULL AND (
                    (scope_kind = 'G' AND company_id IS NULL AND scope_type IS NULL AND resource_id IS NULL)
                    OR (scope_kind = 'E' AND company_id IS NOT NULL AND scope_type IS NULL AND resource_id IS NULL)
                    OR (scope_kind = 'R' AND company_id IS NOT NULL AND scope_type IS NOT NULL AND resource_id IS NOT NULL)
                )))
            AND (resource <> 'auditor' OR (scope_kind = 'R' AND scope_type = 'audits' AND ends_at IS NOT NULL))
        )");
        Schema::table('access_checks', function (Blueprint $t) {
            $t->foreignId('committee_id')->nullable()->constrained('committee_topics');
            $t->string('proposal')->nullable();
        });
        Schema::table('review_dossiers', fn (Blueprint $t) => $t->foreignId('privilege_request_id')->nullable()->constrained('privilege_requests'));
        Schema::table('findings', function (Blueprint $t) {
            $t->string('source')->nullable();
            $t->boolean('released')->nullable();
        });
        PermissionProfiles::install();
    }

    public function down(): void
    {
        if (DB::table('privilege_requests')->whereNotNull('scope_kind')->exists() || DB::table('permission_profiles')->whereNull('code')->exists()) {
            throw new RuntimeException('Hay perfiles o concesiones que deben conservarse. Concilia los accesos antes de revertir.');
        }
        Schema::table('findings', fn (Blueprint $t) => $t->dropColumn(['source', 'released']));
        Schema::table('review_dossiers', fn (Blueprint $t) => $t->dropConstrainedForeignId('privilege_request_id'));
        Schema::table('access_checks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('committee_id');
            $t->dropColumn('proposal');
        });
        Schema::table('privilege_requests', function (Blueprint $t) {
            $t->dropIndex(['user_id', 'status', 'starts_at']);
            $t->dropColumn(['profile_version_id', 'permission_code', 'scope_kind', 'scope_type', 'supersedes_id', 'withdraws_id', 'replaced_at', 'proposal_hash']);
        });
        Schema::dropIfExists('permission_profile_items');
        Schema::dropIfExists('permission_profile_versions');
        Schema::dropIfExists('permission_profiles');
    }
};
