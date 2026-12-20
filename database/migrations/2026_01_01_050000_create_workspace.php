<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_events', function (Blueprint $t) {
            $t->string('result')->default('ok');
        });
        Schema::create('notice_outbox', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('key');
            $t->text('message');
            $t->text('url')->nullable();
            $t->timestampTz('created_at')->useCurrent();
            $t->timestampTz('delivered_at')->nullable()->index();
            $t->unique(['user_id', 'key']);
        });
        Schema::create('channels', function (Blueprint $t) {
            $t->foreignId('company_id')->primary()->constrained();
            $t->boolean('chat')->default(false);
            $t->boolean('slack')->default(false);
        });
        Schema::create('discussion_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('resource');
            $t->unsignedBigInteger('object_id');
            $t->string('kind');
            $t->text('body');
            $t->text('slack_url')->nullable();
            $t->date('remind_on')->nullable();
            $t->timestampTz('created_at')->useCurrent();
            $t->index(['company_id', 'resource', 'object_id', 'kind']);
        });
        Schema::create('indicators', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('name');
            $t->string('kind');
            $t->string('objective')->nullable();
            $t->string('unit');
            $t->decimal('threshold', 15, 4)->nullable();
            $t->string('direction')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'name']);
        });
        Schema::create('measurements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('indicator_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->date('period');
            $t->decimal('value', 15, 4);
            $t->timestamps();
            $t->unique(['indicator_id', 'period']);
        });
        Schema::table('contracts', fn (Blueprint $t) => $t->foreign('document_version_id')->references('id')->on('document_versions'));
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');
    }

    public function down(): void
    {
        Schema::table('contracts', fn (Blueprint $t) => $t->dropForeign(['document_version_id']));
        foreach (['measurements', 'indicators', 'discussion_entries', 'channels', 'notice_outbox'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('audit_events', fn (Blueprint $t) => $t->dropColumn('result'));
    }
};
