<?php

namespace App\Compliance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use JsonException;
use stdClass;

final class EvidenceTextQuery
{
    // La edición de la decisión y el período solicitado definen la evidencia, no las relaciones posteriores.
    private function eligible(): Builder
    {
        return DocumentPolicy::versions()
            ->join('evidence_requests as r', 'r.id', 'doc.request_id')
            ->join('control_decisions as d', 'd.id', 'r.decision_id')
            ->join('control_scopes as s', 's.id', 'd.scope_id')
            ->join('control_editions as e', 'e.id', 'd.edition_id')
            ->join('controls as k', 'k.id', 'd.control_id')
            ->where('doc.kind', 'evidence')->where('e.framework', 'annex')
            ->whereColumn('e.control_id', 'd.control_id')->where('d.applicable', true)
            ->whereColumn('v.company_id', 'doc.company_id')->whereColumn('doc.company_id', 'r.company_id')
            ->whereColumn('s.company_id', 'r.company_id')
            ->whereColumn('r.period_from', '>=', 's.period_from')->whereColumn('r.period_until', '<=', 's.period_until')
            ->whereColumn('r.period_from', '<=', 'r.period_until')
            ->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at');
    }

    /** @return iterable<int> */
    public function historicalIds(int $batch): iterable
    {
        return $this->eligible()->select('v.id')->whereNotExists(
            DB::table('evidence_texts as t')->whereColumn('t.version_id', 'v.id')
                ->whereColumn('t.source_sha256', 'v.sha256')->where('t.status', 'ready')
        )->lazyById($batch, 'v.id', 'id')->pluck('id');
    }

    /** @return Collection<int, stdClass> */
    private function authorized(User $actor, ?int $versionId): Collection
    {
        if (! $actor->enabled() || AuditReaderPolicy::active($actor->id)) {
            return collect();
        }
        $versions = $this->eligible()->select(['v.id', 'v.document_id', 'v.company_id', 'doc.request_id',
            'v.title', 'v.number', 'v.mime', 'v.sha256', 'v.status', 'r.period_from', 'r.period_until']);
        if ($versionId !== null) {
            $v = $versions->where('v.id', $versionId)
                ->addSelect(['v.confirmed_at', 'v.damaged_at', 'd.control_id', 'k.code as control_code'])->first();
            if (! $v || ! DocumentPolicy::download($actor, $v)) {
                return collect();
            }
            if (! Coverage::visibleTo($actor, $v->control_id, $v->company_id)) {
                $v->control_code = null;
            }
            unset($v->control_id, $v->confirmed_at, $v->damaged_at);
            $v->can_manage = $actor->allows('approve', 'evidence', $v->request_id, $v->company_id);

            return collect([$versionId => $v]);
        }

        // Misma proyección de acceso a archivos que la lista de solicitudes de evidencia.
        $visible = Coverage::visibleDecisions($actor)->select(['d.id', 'k.code'])->reorder();
        $versions->leftJoinSub($visible, 'permitted', 'permitted.id', 'r.decision_id')
            ->addSelect('permitted.code as control_code');

        return DB::query()->fromSub(EvidencePolicy::projectGrants($actor, $versions), 'candidate')
            ->where(fn ($q) => $q->where('is_mine', true)->orWhere('grant_file', true))
            ->get(['id', 'document_id', 'company_id', 'request_id', 'title', 'number', 'mime', 'sha256', 'status',
                'period_from', 'period_until', 'control_code', DB::raw('coalesce(grant_approve, false) as can_manage')])->keyBy('id');
    }

    /** @return Collection<int, stdClass> */
    public function forUser(User $actor, ?int $versionId = null): Collection
    {
        return $this->loadPages($this->authorized($actor, $versionId));
    }

    /** @return iterable<array{stdClass, list<array{page:int,text:string,method:string}>}> */
    public function searchPages(User $actor, ?int $company): iterable
    {
        $versions = $this->authorized($actor, null);
        if ($company !== null) {
            $versions = $versions->where('company_id', $company);
        }
        foreach ($versions->chunk(16) as $batch) {
            foreach ($this->loadPages($batch) as $file) {
                // Los metadatos de la cita pueden sobrevivir al lote. Soltar el texto al avanzar.
                $pages = $file->pages;
                unset($file->pages);
                if ($pages) {
                    yield [$file, $pages];
                }
            }
        }
    }

    /**
     * @param  array<int,int>  $ids
     * @return Collection<int, stdClass>
     */
    public function references(User $actor, array $ids): Collection
    {
        $visible = $this->authorized($actor, null)->only($ids);
        if ($visible->isEmpty()) {
            return $visible;
        }
        $readings = DB::table('evidence_texts')->whereIntegerInRaw('version_id', $visible->keys())
            ->get(['version_id', 'source_sha256', 'revision'])->keyBy('version_id');
        foreach ($visible as $file) {
            $reading = $readings->get($file->id);
            $file->revision = $reading && hash_equals($file->sha256, $reading->source_sha256) ? $reading->revision : 0;
        }

        return $visible;
    }

    /**
     * @param  Collection<int, stdClass>  $versions
     * @return Collection<int, stdClass>
     */
    private function loadPages(Collection $versions): Collection
    {
        if ($versions->isEmpty()) {
            return $versions;
        }

        // No se recupera el texto cifrado de las versiones sin permiso de archivo.
        $texts = DB::table('evidence_texts')->whereIntegerInRaw('version_id', $versions->keys())->get()->keyBy('version_id');
        foreach ($versions as $v) {
            $v->pages = [];
            $v->revision = 0;
            $v->reviewed = false;
            $v->processing_status = 'none';
            $text = $texts->get($v->id);
            if (! $text || ! hash_equals($v->sha256, $text->source_sha256)) {
                continue;
            }

            $v->processing_status = $text->status;
            if ($text->pages !== null) {
                try {
                    $v->pages = json_decode(Crypt::decryptString($text->pages), true, 8, JSON_THROW_ON_ERROR);
                    $v->revision = $text->revision;
                    $v->reviewed = $text->reviewed_at !== null;
                } catch (DecryptException|JsonException) {
                    $v->processing_status = 'failed';
                }
            }
        }

        return $versions;
    }
}
