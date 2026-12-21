<?php

namespace App\Mcp\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\Coverage;
use App\Compliance\Queries\DocumentReadingBatch;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Risk\Models\Risk;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * @phpstan-type Score array{score: int|float, scale: int, assessed_on: string}
 * @phpstan-type RiskSummary array{
 *     id: int, company_id: int, name: string, method: string,
 *     inherent: ?Score, residual: ?Score, pending: bool
 * }
 */
final class ConsultationQuery
{
    /** @return array{items: list<array<string, mixed>>, next_after: ?int} */
    public function read(User $actor, string $resource, ?int $companyId = null, ?int $after = null, int $limit = 20): array
    {
        if ($limit < 1 || $limit > 50 || ($companyId !== null && $companyId < 1) || $after < 0) {
            throw new InvalidArgumentException('Parámetros de consulta inválidos.');
        }
        $after ??= 0;
        $rows = match ($resource) {
            'controls', 'maturity' => $this->controls($actor, $companyId, $after, $limit + 1, $resource === 'maturity'),
            'risks' => $this->risks($actor, $companyId, $after, $limit + 1),
            'documents' => $this->documents($actor, $companyId, $after, $limit + 1),
            'evidence' => $this->evidence($actor, $companyId, $after, $limit + 1),
            default => throw new InvalidArgumentException('Consulta desconocida.'),
        };

        return [
            'items' => $rows->take($limit)->values()->all(),
            'next_after' => $rows->count() > $limit ? $rows[$limit - 1]['id'] : null,
        ];
    }

    /** @return Collection<int, covariant array<string, scalar|null>> */
    private function controls(User $actor, ?int $company, int $after, int $count, bool $maturity): Collection
    {
        $date = today()->toDateString();
        $decisions = Scope::restrict(Coverage::onDate($date), $actor, 'control', 'd.control_id', 's.company_id')
            ->when($company, fn ($q) => $q->where('s.company_id', $company))
            ->when($maturity, fn ($q) => $q->where('d.applicable', true))
            ->where('d.id', '>', $after)->limit($count);

        return Coverage::states($decisions, $date)->map(function ($cell) use ($maturity) {
            $row = Arr::only((array) $cell, ['id', 'company_id', 'control_id', 'scope_id', 'code', 'name']);
            if (! $maturity) {
                return $row + Arr::only((array) $cell, ['framework', 'edition', 'applicable', 'implemented', 'verified']);
            }

            return $row + [
                'current_level' => $cell->current_level, 'projected_level' => $cell->projected_level,
                'target_level' => $cell->target_level,
                'gap' => isset($cell->current_level, $cell->target_level) ? $cell->target_level - $cell->current_level : null,
            ];
        });
    }

    /** @return Collection<int, covariant RiskSummary> */
    private function risks(User $actor, ?int $company, int $after, int $count): Collection
    {
        $risks = Scope::restrict(Risk::query()->toBase(), $actor, 'risks', 'risks.id', 'risks.company_id')
            ->when($company, fn ($q) => $q->where('company_id', $company))
            ->where('id', '>', $after)->orderBy('id')->limit($count)->get(['id', 'company_id', 'name', 'method']);
        $latest = DB::table('risk_assessments')->whereIn('risk_id', $risks->pluck('id'))
            ->whereIn('kind', ['inherente', 'residual'])->distinct('risk_id', 'kind')
            ->orderBy('risk_id')->orderBy('kind')->orderByDesc('assessed_on')->orderByDesc('id')
            ->get(['risk_id', 'kind', 'score', 'scale', 'assessed_on', 'support']);
        $support = $latest->where('kind', 'residual')->mapWithKeys(fn ($a) => [
            $a->risk_id => array_keys(json_decode($a->support, true, flags: JSON_THROW_ON_ERROR)),
        ]);
        $controls = $support->flatten()->unique();
        $verified = [];
        if ($controls->isNotEmpty()) {
            $date = today()->toDateString();
            $decisions = Coverage::onDate($date)->whereIn('s.company_id', $risks->pluck('company_id')->unique())
                ->whereIn('d.control_id', $controls)->where('d.applicable', true);
            $verified = Coverage::verificationByCompany(Coverage::states($decisions, $date)->groupBy('control_id'));
        }
        $assessments = $latest->groupBy('risk_id');

        return $risks->map(function ($risk) use ($assessments, $support, $verified) {
            $scores = $assessments->get($risk->id, collect())->mapWithKeys(fn ($a) => [
                $a->kind => ['score' => $a->score, 'scale' => $a->scale, 'assessed_on' => $a->assessed_on],
            ]);

            return [
                'id' => $risk->id, 'company_id' => $risk->company_id, 'name' => $risk->name, 'method' => $risk->method,
                'inherent' => $scores->get('inherente'), 'residual' => $scores->get('residual'),
                'pending' => collect($support->get($risk->id, []))->contains(fn ($id) => ! ($verified[$risk->company_id][$id] ?? false)),
            ];
        });
    }

    /** @return Collection<int, covariant array<string, int|string|null>> */
    private function documents(User $actor, ?int $company, int $after, int $count): Collection
    {
        $versions = DocumentPolicy::current()
            ->select('v.id', 'v.company_id', 'v.document_id', 'v.title', 'doc.kind', 'v.number', 'v.valid_from', 'v.valid_until',
                'v.organization_wide', 'v.created_at', 'v.target_company_id', 'v.area_id', 'v.position_id')
            ->when($company, fn ($q) => $q->where('v.company_id', $company))
            ->where('v.id', '>', $after)->lazyById(100, 'v.id', 'id');

        return $versions->chunk(100)->flatMap(function ($chunk) use ($actor) {
            $batch = $chunk->collect();
            $access = new DocumentReadingBatch(collect([$actor]), $batch);

            return $batch->filter(fn ($v) => $access->granted($actor, $v) !== null);
        })->take($count)->map(fn ($v) => Arr::only((array) $v, [
            'id', 'company_id', 'document_id', 'title', 'kind', 'number', 'valid_from', 'valid_until',
        ]))->values()->collect();
    }

    /** @return Collection<int, covariant array<string, int|string|null>> */
    private function evidence(User $actor, ?int $company, int $after, int $count): Collection
    {
        $requests = DB::table('evidence_requests as r')
            ->select('r.id', 'r.company_id', 'r.decision_id', 'r.owner_id', 'r.owner_position_id', 'r.title', 'r.status',
                'r.period_from', 'r.period_until', 'r.due_on')
            ->when($company, fn ($q) => $q->where('r.company_id', $company))
            ->where('r.id', '>', $after);
        // Descartar en bloque las solicitudes ajenas. La política decide cada caso, incluidas las prórrogas.
        if (! $actor->allows('view', 'evidence')) {
            $grant = fn (string $action) => AccessPolicy::grants($actor, $action, 'evidence')
                ->where(fn ($q) => $q->whereNull('resource_id')->orWhereColumn('resource_id', 'r.id'))
                ->where(fn ($q) => $q->whereNull('company_id')->orWhereColumn('company_id', 'r.company_id'));
            $requests->where(fn ($q) => $q
                ->whereIn('r.id', EvidencePolicy::ownedBy($actor)->select('r.id'))
                ->orWhereExists($grant('view'))->orWhereExists($grant('upload'))->orWhereExists($grant('approve'))
                ->orWhereExists(DB::table('evidence_events')->whereColumn('request_id', 'r.id')
                    ->where('kind', 'extension')->whereNull('approved')));
        }

        return $requests->lazyById(100, 'r.id', 'id')
            ->filter(fn ($item) => EvidencePolicy::view($actor, $item))->take($count)
            ->map(fn ($item) => Arr::only((array) $item, [
                'id', 'company_id', 'title', 'status', 'period_from', 'period_until', 'due_on',
            ]))->values()->collect();
    }
}
