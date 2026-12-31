<?php

namespace App\Compliance\Console\Commands;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\DocumentSearchText;
use App\Workspace\Queries\SemanticRanking;
use Illuminate\Console\Command;

final class WarmDocumentSearch extends Command
{
    protected $signature = 'tayka:preparar-busqueda-documental {--semantica : Preparar también los vectores en memoria}';

    protected $description = 'Prepara la caché cifrada de búsqueda de la biblioteca sin publicar su contenido';

    public function handle(DocumentSearchText $search): int
    {
        $versions = DocumentPolicy::versions()
            ->whereNull('doc.request_id')->whereColumn('v.company_id', 'doc.company_id')
            ->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at')
            ->where('v.status', '!=', 'obsolete')
            ->where(fn ($query) => $query->where('v.status', '!=', 'published')
                ->orWhereIn('v.id', DocumentPolicy::current()->select('v.id')))
            ->lazyById(64, 'v.id', 'id');

        $ranking = $this->option('semantica') && config('semantic.enabled') ? SemanticRanking::warmup() : null;
        $total = $empty = 0;
        foreach ($versions->chunk(32) as $batch) {
            $files = $batch->collect()->keyBy('id');
            foreach ($search->texts($files) as $id => $text) {
                $ranking?->add("documents:$id", $files->get($id)->title, $text);
                $total++;
                if ($text === '') {
                    $empty++;
                }
            }
        }
        $ranking?->results();
        if ($this->option('semantica') && ! $ranking?->available()) {
            $this->warn('Se preparó el texto. El motor semántico está desactivado o no está disponible.');

            return self::FAILURE;
        }
        $this->info("Versiones revisadas $total. Sin texto extraíble $empty.");

        return self::SUCCESS;
    }
}
