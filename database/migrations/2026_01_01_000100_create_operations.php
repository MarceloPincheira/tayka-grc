<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('event');
            $t->string('object_type');
            $t->string('object_id');
            $t->jsonb('changes');
            $t->timestampTz('created_at')->useCurrent();
            $t->index(['object_type', 'object_id']);
            $t->index(['user_id', 'created_at']);
        });
        Schema::create('inbox_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('key');
            $t->text('message');
            $t->text('url')->nullable();
            $t->timestampTz('read_at')->nullable();
            $t->timestampTz('created_at')->useCurrent();
            $t->unique(['user_id', 'key']);
            $t->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_messages');
        Schema::dropIfExists('audit_events');
    }
};
