<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('document_template_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('document_templates');
            $table->unsignedInteger('revision');
            $table->string('name', 120);
            $table->string('kind', 20);
            $table->text('layout');
            $table->text('body');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at');
            $table->unique(['template_id', 'revision']);
        });
        Schema::create('document_designs', function (Blueprint $table) {
            $table->foreignId('version_id')->primary()->constrained('document_versions');
            $table->foreignId('template_revision_id')->constrained('document_template_revisions');
            $table->text('editor');
        });

        // Son modelos de trabajo disponibles en cada instalación, incluso sin datos de ejemplo.
        foreach ($this->catalog() as [$name, $kind, $color, $sections, $columns]) {
            $layout = [
                'paper' => 'A4', 'orientation' => count($columns) > 4 ? 'landscape' : 'portrait',
                'margins' => ['top' => 25, 'right' => 20, 'bottom' => 22, 'left' => 20],
                'fontFamily' => 'Arial', 'fontSize' => 11, 'color' => $color,
                'header' => '{{grupo.nombre}} · {{documento.codigo}} · v{{documento.version}}',
                'footer' => 'Página {{pagina.actual}} de {{pagina.total}}',
                'before' => 'Vigencia · {{documento.vigencia}}', 'after' => 'Aprobación · {{documento.aprobador}}',
                'logoPosition' => 'header', 'logoAlign' => 'left', 'logoWidth' => 120,
            ];
            $content = [];
            foreach ($sections as $title => $hint) {
                $content[] = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => $title]]];
                $content[] = $this->paragraph($hint);
            }
            $content[] = ['type' => 'table', 'attrs' => ['border' => 'all'], 'content' => [
                ['type' => 'tableRow', 'content' => array_map(fn ($title) => ['type' => 'tableHeader', 'content' => [$this->paragraph($title)]], $columns)],
                ['type' => 'tableRow', 'content' => array_fill(0, count($columns), ['type' => 'tableCell', 'content' => [['type' => 'paragraph']]])],
            ]];
            DB::table('document_template_revisions')->insert([
                'template_id' => DB::table('document_templates')->insertGetId([]),
                'revision' => 1, 'name' => $name, 'kind' => $kind,
                'layout' => Crypt::encryptString(json_encode($layout, JSON_THROW_ON_ERROR)),
                'body' => Crypt::encryptString(json_encode(['type' => 'doc', 'content' => $content], JSON_THROW_ON_ERROR)),
                'created_at' => now(),
            ]);
        }
    }

    /** @return array{type:'paragraph', content:list<array{type:'text', text:string}>} */
    private function paragraph(string $text): array
    {
        return ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
    }

    /** @return list<array{string, string, string, array<string, string>, list<string>}> */
    private function catalog(): array
    {
        return [
            ['Política', 'policy', '#08796b', [
                '1. Objetivo' => 'Define el compromiso que asume la organización para proteger la información.',
                '2. Alcance' => 'Identifica los procesos, las personas y los activos cubiertos por esta política.',
                '3. Directrices' => 'Establece los requisitos y cómo se gestionan las excepciones.',
                '4. Responsabilidades' => 'Asigna la aplicación de cada directriz y su revisión periódica.',
            ], ['Cargo', 'Responsabilidad', 'Frecuencia de revisión']],
            ['Procedimiento', 'procedure', '#1d6387', [
                '1. Propósito y alcance' => 'Indica qué activa el procedimiento y qué resultado se espera.',
                '2. Entradas' => 'Detalla las autorizaciones, los datos y los recursos necesarios.',
                '3. Desarrollo' => 'Ordena los pasos e identifica quién conserva cada registro.',
            ], ['Paso', 'Actividad', 'Responsable', 'Evidencia']],
            ['Instrucción técnica', 'procedure', '#344b75', [
                '1. Preparación' => 'Documenta las herramientas necesarias y las condiciones previas.',
                '2. Ejecución y verificación' => 'Registra el resultado esperado y el criterio para revertir un cambio.',
            ], ['Acción', 'Resultado esperado', 'Comprobación']],
            ['Manual', 'procedure', '#155e75', [
                '1. Introducción' => 'Especifica quién utilizará el manual y su finalidad.',
                '2. Operación' => 'Describe las actividades frecuentes y el tratamiento de excepciones.',
                '3. Referencias' => 'Relaciona las instrucciones y los procedimientos complementarios.',
            ], ['Código', 'Documento', 'Aplicación']],
            ['Acta de comité', 'procedure', '#65518b', [
                '1. Sesión y asistentes' => 'Registra la fecha de la sesión, los asistentes y el quórum.',
                '2. Temas tratados' => 'Resume los antecedentes y las decisiones adoptadas.',
                '3. Seguimiento' => 'Identifica el responsable y el plazo de cada acuerdo.',
            ], ['Acuerdo', 'Responsable', 'Plazo', 'Estado']],
        ];
    }

    public function down(): void
    {
        if (DB::table('document_designs')->exists() || DB::table('document_template_revisions')->count() > count($this->catalog())) {
            throw new RuntimeException('Hay plantillas personalizadas o versiones vinculadas. Conserva el historial documental.');
        }
        Schema::dropIfExists('document_designs');
        Schema::dropIfExists('document_template_revisions');
        Schema::dropIfExists('document_templates');
    }
};
