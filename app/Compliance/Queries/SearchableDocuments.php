<?php

namespace App\Compliance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Illuminate\Support\Collection;
use stdClass;

final class SearchableDocuments
{
    /**
     * Selecciona una versión por documento después de aplicar la visibilidad de ambas vistas.
     * Un borrador privado nunca desplaza la publicación vigente de un lector.
     *
     * @return Collection<int, stdClass>
     */
    public function forUser(User $actor): Collection
    {
        if (! $actor->enabled() || AuditReaderPolicy::active($actor->id)) {
            return collect();
        }

        $candidates = DocumentPolicy::versions()
            ->whereNull('doc.request_id')->whereColumn('doc.company_id', 'v.company_id')
            ->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at')
            ->where(fn ($q) => $q->whereIn('v.status', ['draft', 'review', 'approved'])
                ->orWhereIn('v.id', DocumentPolicy::current()->select('v.id')))
            ->orderByDesc('v.number')->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $rights = new DocumentCapabilities($actor);
        $readings = new DocumentReadingBatch(collect([$actor]), $candidates->where('status', 'published'));
        $visible = [];
        foreach ($candidates as $version) {
            if (isset($visible[$version->document_id])) {
                continue;
            }
            $reading = $version->status === 'published' && $readings->granted($actor, $version) !== null;
            $access = $rights->forVersion($version, $reading && $readings->direct($actor, $version));
            $managed = DocumentCapabilities::visible($version, $access);
            if (! $access['can_file'] || (! $managed && ! $reading)) {
                continue;
            }
            if (! DocumentPolicy::download($actor, $version)) {
                continue;
            }
            $version->search_url = $managed ? "/evidencias?view=documentos&version_id=$version->id"
                : "/evidencias?view=lecturas&reading_id=$version->id";
            $visible[$version->document_id] = $version;
        }

        return collect($visible)->keyBy('id');
    }
}
