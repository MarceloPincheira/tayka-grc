<?php

namespace App\Diligence\Queries;

use App\Compliance\Models\Control;
use App\Compliance\Models\DocumentVersion;
use App\Compliance\Policies\DocumentPolicy;
use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\Backing;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** Permisos sobre los respaldos del cuestionario, compartidos por respuestas y entregas. */
final readonly class QuestionnaireBackingQuery
{
    /** @var list<array{id: int, name: string}> */
    public array $available;

    /** @var Collection<int, Control> */
    public Collection $controls;

    /** @var array<int, array{previewable: bool}> */
    private array $readable;

    /** @var list<int> */
    private array $controlIds;

    /** @param Collection<int, Answer> $answers */
    public function __construct(User $user, Questionnaire $item, Collection $answers, bool $canUpdate)
    {
        $this->available = $canUpdate ? Backing::versions($user, $item->company_id) : [];
        $this->controls = Control::query()
            ->get(['id', 'name'])
            ->filter(fn (Control $control) => $user->allows('view', 'control', $control->id, $item->company_id))
            ->values();
        $this->controlIds = $this->controls->modelKeys();
        $this->readable = DocumentPolicy::permitted($user, $answers->pluck('versions')->flatten());
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function visibleVersions(array $ids): array
    {
        return array_values(array_filter($ids, fn ($id) => isset($this->readable[$id])));
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function previewableVersions(array $ids): array
    {
        return array_values(array_filter($ids, fn ($id) => $this->readable[$id]['previewable'] ?? false));
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function visibleControls(array $ids): array
    {
        return array_values(array_intersect($ids, $this->controlIds));
    }

    /**
     * @param  list<int>  $stale
     * @return list<array{from: int, to: int}>
     */
    public function replacements(array $stale): array
    {
        if (! $stale || ! $this->available) {
            return [];
        }

        $documents = DocumentVersion::query()->whereKey($stale)->pluck('document_id', 'id');
        $current = DocumentVersion::query()
            ->whereKey(array_column($this->available, 'id'))
            ->whereIn('document_id', $documents)
            ->pluck('id', 'document_id');

        $replacements = [];
        foreach ($documents as $old => $document) {
            if ($current->has($document)) {
                $replacements[] = ['from' => $old, 'to' => $current[$document]];
            }
        }

        return $replacements;
    }
}
