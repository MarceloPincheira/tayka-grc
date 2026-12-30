<?php

namespace App\Compliance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Models\User;
use Illuminate\Support\Collection;
use stdClass;

/**
 * @phpstan-import-type SourceCell from Coverage
 * @phpstan-import-type VisibleCell from Coverage
 * @phpstan-import-type Assessment from Coverage
 * @phpstan-import-type Filters from Coverage
 * @phpstan-import-type ControlRow from Coverage
 */
final class CoverageProjection
{
    /**
     * @param  array<int, array{previewable: bool}>  $permittedVersions
     * @param  Collection<int, int>|null  $validToday
     */
    private function __construct(
        private User $actor,
        private array $permittedVersions,
        private ?Collection $validToday,
    ) {}

    /**
     * @param  Collection<int, Collection<int, SourceCell>>  $groups
     * @param  Filters  $filters
     * @return list<ControlRow>
     */
    public static function forUser(
        User $actor,
        Collection $groups,
        ?int $companyId,
        array $filters,
        string $date,
    ): array {
        $visible = [];
        foreach ($groups as $control => $decisions) {
            $cells = $decisions->filter(fn ($cell) => ($companyId === null || $cell['company_id'] === $companyId)
                && (! isset($filters['scope_id']) || $cell['scope_id'] === (int) $filters['scope_id'])
                && (! isset($filters['country']) || $cell['country'] === $filters['country'])
                && Coverage::visibleTo($actor, $control, $cell['company_id'])
            );

            if ($cells->isNotEmpty()) {
                $visible[$control] = $cells;
            }
        }

        $projection = self::withDocumentPermissions($actor, collect($visible)->flatten(1), $date);
        $rows = [];
        foreach ($visible as $control => $cells) {
            $rows[] = $projection->row($groups[$control], $cells);
        }

        return $rows;
    }

    /** @param Collection<int, SourceCell> $cells */
    private static function withDocumentPermissions(User $actor, Collection $cells, string $date): self
    {
        $history = $cells->pluck('history')->flatten(1);
        $versions = $history->pluck('version_id')->merge($history->pluck('document_version_id'));
        $permittedVersions = DocumentPolicy::permitted($actor, $versions);

        // Las nuevas evaluaciones siempre se registran hoy, incluso al consultar otro corte.
        $today = today()->toDateString();
        $validToday = null;
        if ($date !== $today) {
            $validToday = Coverage::valid($today)
                ->whereIn('v.id', $cells->pluck('versions')->flatten()->unique())
                ->pluck('v.id')
                ->flip();
        }

        return new self($actor, $permittedVersions, $validToday);
    }

    /**
     * Una empresa cuenta una vez al completar todos sus servicios. Los filtros solo limitan el detalle.
     *
     * @param  Collection<int, SourceCell>  $all
     * @param  Collection<int, SourceCell>  $visible
     * @return ControlRow
     */
    private function row(Collection $all, Collection $visible): array
    {
        $control = $all->first();
        $companies = $all->where('applicable', true)->groupBy('company_id');
        $implemented = $companies->filter(fn ($cells) => $cells->every('implemented', true))->count();
        $total = $companies->count();

        return [
            'id' => $control['control_id'],
            'code' => $control['code'],
            'name' => $control['name'],
            'implemented_count' => $implemented,
            'company_count' => $total,
            'coverage' => $total ? round(100 * $implemented / $total, 2) : null,
            'verified' => $total > 0 && $companies->every(fn ($cells) => $cells->every('verified', true)),
            'cells' => array_map($this->visibleCell(...), $visible->values()->all()),
        ];
    }

    /**
     * @param  SourceCell  $cell
     * @return VisibleCell
     */
    private function visibleCell(array $cell): array
    {
        $company = $cell['company_id'];
        $documents = [];
        foreach ($cell['documents'] as $file) {
            if ($this->canRead($file)) {
                $documents[] = [
                    'id' => $file->id,
                    'title' => $file->title,
                    'number' => $file->number,
                    'period_from' => $file->period_from,
                    'period_until' => $file->period_until,
                    'available_today' => $this->validToday === null || $this->validToday->has($file->id),
                ];
            }
        }

        $cell['editable'] = $this->actor->allows('update', 'control', $cell['control_id'], $company, 'control.assess');
        $cell['testable'] = $this->actor->allows('update', 'control', $cell['control_id'], $company, 'control.test');
        $cell['reusable'] = $this->actor->allows('manage', 'control', $cell['control_id'], $company, 'control.reuse');
        $cell['assignable'] = $this->actor->allows('manage', 'control', $cell['control_id'], $company, 'control.owner');
        $cell['requestable'] = $this->actor->allows('create', 'evidence', null, $company);
        $cell['documents'] = $documents;
        $cell['versions'] = array_column($documents, 'id');
        $cell['history'] = array_map($this->visibleAssessment(...), $cell['history']);

        return $cell;
    }

    private function canRead(stdClass $file): bool
    {
        return EvidencePolicy::file($this->actor, (object) [
            'id' => $file->request_id,
            'company_id' => $file->company_id,
            'owner_id' => $file->owner_id,
            'owner_position_id' => $file->owner_position_id,
        ]);
    }

    /**
     * @param  Assessment  $assessment
     * @return Assessment
     */
    private function visibleAssessment(array $assessment): array
    {
        $document = $assessment['document_version_id'];
        $assessment['document_previewable'] = $this->permittedVersions[$document]['previewable'] ?? false;

        foreach (['version_id', 'document_version_id'] as $reference) {
            if (! isset($this->permittedVersions[$assessment[$reference]])) {
                $assessment[$reference] = null;
            }
        }

        return $assessment;
    }
}
