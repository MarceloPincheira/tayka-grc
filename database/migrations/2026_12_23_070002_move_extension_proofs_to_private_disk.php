<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('extension_proofs', 'content')) {
            return;
        }
        Schema::table('extension_proofs', function (Blueprint $t) {
            $t->string('object_key')->nullable()->unique();
            $t->unsignedInteger('bytes')->nullable();
            $t->string('mime')->nullable();
            $t->foreignId('author_id')->nullable()->constrained('users');
        });
        foreach (DB::table('extension_proofs')->lazyById(5) as $row) {
            $key = 'extension/'.Str::uuid();
            $bytes = $this->verified($row->content, $row->sha256);
            $disk = Storage::disk('private');
            $disk->put($key, $row->content, ['visibility' => 'private']);
            $this->verified($disk->get($key), $row->sha256);
            DB::table('extension_proofs')->where('id', $row->id)->update([
                'object_key' => $key, 'bytes' => strlen($bytes), 'mime' => (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes),
                'author_id' => $this->author($row->id),
            ]);
        }
        Schema::table('extension_proofs', function (Blueprint $t) {
            $t->string('object_key')->nullable(false)->change();
            $t->unsignedInteger('bytes')->nullable(false)->change();
            $t->string('mime')->nullable(false)->change();
            $t->foreignId('author_id')->nullable(false)->change();
            $t->dropColumn('content');
        });
    }

    public function down(): void
    {
        Schema::table('extension_proofs', fn (Blueprint $t) => $t->longText('content')->nullable());
        foreach (DB::table('extension_proofs')->lazyById(5) as $row) {
            $content = Storage::disk('private')->get($row->object_key);
            $this->verified($content, $row->sha256);
            DB::table('extension_proofs')->where('id', $row->id)->update(['content' => $content]);
        }
        Schema::table('extension_proofs', function (Blueprint $t) {
            $t->longText('content')->nullable(false)->change();
            $t->dropConstrainedForeignId('author_id');
            $t->dropColumn(['object_key', 'bytes', 'mime']);
        });
    }

    private function verified(?string $encrypted, string $hash): string
    {
        $bytes = $encrypted === null ? false : base64_decode(Crypt::decryptString($encrypted), true);
        if ($bytes === false || ! hash_equals($hash, hash('sha256', $bytes))) {
            throw new RuntimeException('No se puede migrar un respaldo sin verificar su integridad.');
        }

        return $bytes;
    }

    private function author(int $proof): int
    {
        foreach (['recovery_plans' => 'author_id', 'recovery_exercises' => 'closed_by', 'training_assignments' => 'recorded_by',
            'training_attempts' => 'author_id', 'change_events' => 'author_id', 'retention_decisions' => 'author_id',
            'subject_requests' => 'responded_by', 'privacy_incidents' => 'author_id'] as $table => $column) {
            $actor = DB::table($table)->where('proof_id', $proof)->value($column);
            if ($actor !== null) {
                return $actor;
            }
        }
        throw new RuntimeException('No se determinó la autoría de un respaldo anterior.');
    }
};
