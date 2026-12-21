<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // El catálogo anterior incluía Registro antes del acta.
        $originals = [1 => 'Política', 2 => 'Procedimiento', 3 => 'Instrucción técnica', 4 => 'Manual',
            5 => 'Acta de comité', 6 => 'Acta de comité'];
        $templates = DB::table('document_templates')->whereIn('id', array_keys($originals))
            ->whereNull('deleted_at')->orderBy('id')->lockForUpdate()->pluck('id');
        foreach ($templates as $id) {
            $revision = DB::table('document_template_revisions')->where('template_id', $id)->orderByDesc('revision')->first();
            if (! $revision || $revision->revision !== 1 || $revision->author_id !== null || $revision->name !== $originals[$id]) {
                continue;
            }
            $layout = json_decode(Crypt::decryptString($revision->layout), true, 32, JSON_THROW_ON_ERROR);
            if ($layout['footer'] !== 'Uso interno · Página {{pagina.actual}} de {{pagina.total}}') {
                continue;
            }
            $layout['footer'] = 'Página {{pagina.actual}} de {{pagina.total}}';
            DB::table('document_template_revisions')->insert([
                'template_id' => $id, 'revision' => 2, 'name' => $revision->name, 'kind' => $revision->kind,
                'layout' => Crypt::encryptString(json_encode($layout, JSON_THROW_ON_ERROR)),
                'body' => $revision->body, 'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // No se eliminan revisiones que ya pueden respaldar documentos.
    }
};
