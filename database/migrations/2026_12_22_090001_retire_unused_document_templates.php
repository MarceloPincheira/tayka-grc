<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ORIGINALS = [
        5 => 'Registro',
        7 => 'Informe de auditoría',
        8 => 'Informe de riesgos',
        9 => 'Declaración de aplicabilidad',
        10 => 'Plan de tratamiento',
    ];

    public function up(): void
    {
        Schema::table('document_templates', fn (Blueprint $table) => $table->softDeletesTz());

        // Solo el catálogo anterior instalaba el acta en la sexta posición.
        if (! DB::table('document_template_revisions')->where([
            'template_id' => 6, 'revision' => 1, 'name' => 'Acta de comité', 'author_id' => null,
        ])->exists()) {
            return;
        }

        foreach (self::ORIGINALS as $id => $name) {
            $template = DB::table('document_templates')->where('id', $id);
            if (! (clone $template)->lockForUpdate()->first()) {
                continue;
            }
            $revisions = DB::table('document_template_revisions')->where('template_id', $id);
            $original = (clone $revisions)->where(['revision' => 1, 'name' => $name, 'author_id' => null])->first(['id']);
            if (! $original || (clone $revisions)->where('revision', '>', 1)->exists()) {
                continue;
            }

            if (DB::table('document_designs')->where('template_revision_id', $original->id)->exists()) {
                $template->update(['deleted_at' => now()]);
            } else {
                $revisions->where('id', $original->id)->delete();
                $template->delete();
            }
        }
    }

    public function down(): void
    {
        // Las revisiones vinculadas siguen intactas. No se recrean modelos sin uso.
        Schema::table('document_templates', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
