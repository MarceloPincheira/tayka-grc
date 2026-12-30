<?php

namespace App\Workspace\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\DocumentReadingBatch;
use App\Extension\Policies\TrainingPolicy;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Queries\RiskQuery;
use Illuminate\Database\Query\Builder;

/**
 * @phpstan-type Item array{kind: string, title: string, due_on: ?string, url: string}
 */
final class PersonalWorkQuery
{
    public function __construct(private ReviewScheduleQuery $schedule) {}

    /** @return list<Item> */
    public function pending(User $actor): array
    {
        if (! $actor->enabled()) {
            return [];
        }
        $items = [
            ...$this->actions($actor),
            ...$this->deliveries($actor),
            ...$this->readings($actor),
            ...$this->training($actor),
            ...$this->approvals($actor),
            ...$this->reviews($actor),
        ];

        usort($items, fn ($a, $b) => [
            $a['due_on'] === null, $a['due_on'], $a['url'],
        ] <=> [
            $b['due_on'] === null, $b['due_on'], $b['url'],
        ]);

        return $items;
    }

    /** @return iterable<Item> */
    private function actions(User $actor): iterable
    {
        $assigned = Position::assignmentsFor($actor)
            ->whereColumn('a.company_id', 'actions.company_id')
            ->whereColumn('a.position_id', 'actions.owner_position_id');
        $actions = Scope::restrict(RiskQuery::actions(), $actor, 'actions', 'actions.id', 'actions.company_id')
            ->whereExists($assigned)
            ->where('actions.progress', '<', 100)
            ->get();

        foreach ($actions as $action) {
            yield $this->item('action', $action->name, $action->due_on, '/acciones?id='.$action->id);
        }
    }

    /** @return iterable<Item> */
    private function deliveries(User $actor): iterable
    {
        $requests = EvidencePolicy::visibleTo($actor)
            ->whereIn('r.id', EvidencePolicy::ownedBy($actor)->select('r.id'))
            ->whereIn('r.status', ['open', 'observed'])
            ->get(['r.id', 'r.title', 'r.due_on']);

        foreach ($requests as $request) {
            yield $this->item('submit', $request->title, $request->due_on, '/evidencias?request_id='.$request->id);
        }
    }

    /** @return iterable<Item> */
    private function training(User $actor): iterable
    {
        $courses = TrainingPolicy::personal($actor)
            ->whereHas('assignments', fn ($q) => $q->where('person_id', $actor->person_id)->whereNull('passed_at'))
            ->get(['id', 'name', 'due_on']);

        foreach ($courses as $course) {
            yield $this->item('training', $course->name, $course->due_on, "/capacitacion?id=$course->id&scope=mine");
        }
    }

    /** @return iterable<Item> */
    private function readings(User $actor): iterable
    {
        $versions = DocumentPolicy::current()
            ->whereIn('doc.kind', DocumentPolicy::READING_KINDS)
            ->where('v.confirmation', true)
            ->whereNotExists(fn (Builder $read) => $read->from('document_readings')
                ->whereColumn('version_id', 'v.id')->where('user_id', $actor->id))
            ->get();

        if ($versions->isEmpty()) {
            return;
        }

        $batch = new DocumentReadingBatch(collect([$actor]), $versions);
        foreach ($versions as $version) {
            $grant = $batch->granted($actor, $version);
            $due = $grant ? DocumentPolicy::deadline($actor, $version, $grant, $batch) : null;
            if ($due) {
                yield $this->item('read', $version->title, $due, '/evidencias?view=lecturas&reading_id='.$version->id);
            }
        }
    }

    /** @return iterable<Item> */
    private function approvals(User $actor): iterable
    {
        $documents = DocumentPolicy::approvalsFor($actor)->select('v.id', 'v.title')->get();
        foreach ($documents as $doc) {
            yield $this->item('approve', $doc->title, null, '/evidencias?view=documentos&version_id='.$doc->id);
        }

        // La fecha de entrega del responsable no es un plazo para quien toma la decisión.
        $reviews = EvidencePolicy::pendingReviews($actor)->get(['r.id', 'r.title']);
        foreach ($reviews as $request) {
            yield $this->item('review', $request->title, null, '/evidencias?request_id='.$request->id);
        }

        $extensions = EvidencePolicy::pendingExtensions($actor)->get(['r.id', 'r.title']);
        foreach ($extensions as $request) {
            yield $this->item('extension', $request->title, null, '/evidencias?request_id='.$request->id);
        }
    }

    /** @return iterable<Item> */
    private function reviews(User $actor): iterable
    {
        foreach ($this->schedule->pending($actor) as $item) {
            yield $this->item('operational_review', $item['title'], $item['due_on'], $item['url']);
        }
    }

    /** @return Item */
    private function item(string $kind, string $title, ?string $due, string $url): array
    {
        return ['kind' => $kind, 'title' => $title, 'due_on' => $due, 'url' => $url];
    }
}
