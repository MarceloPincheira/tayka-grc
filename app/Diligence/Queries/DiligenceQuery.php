<?php

namespace App\Diligence\Queries;

use App\Diligence\Actions\PrepareQuestionnaire;
use App\Diligence\Models\Questionnaire;
use App\Identity\Models\Company;
use App\Identity\Models\Position;
use App\Models\User;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class DiligenceQuery
{
    /**
     * @return array{
     *     officer: bool, actor: int, companies: Collection<int, stdClass>,
     *     records: Collection<int, covariant array{id: int, title: string, company_id: int, ...}>, selected: int|null,
     *     answers?: Collection<int, covariant array{id: int, question: string, editable: bool, ...}>,
     *     manage?: bool, clarification?: string|null, ...
     * }
     */
    public function page(User $user, ?int $id): array
    {
        $companies = Scope::companies($user, 'diligence');
        $rows = Questionnaire::query()
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Questionnaire $item) => $item->accessible($user))
            ->values();
        abort_unless($rows->isNotEmpty() || $companies->isNotEmpty() || $user->allows('view', 'diligence'), 403);

        $selected = $id ? $rows->firstWhere('id', $id) : null;
        abort_if($id && ! $selected, 403);
        $officer = $user->hasRole('oficial');
        $page = [
            'officer' => $officer,
            'actor' => $user->id,
            'companies' => Scope::companies($user, 'diligence', 'manage', 'diligence.create'),
            'records' => $this->records($rows),
            'selected' => $id,
        ];
        if (! $selected) {
            return $page;
        }

        $previous = $rows->firstWhere('id', $selected->previous_id);
        $manage = $selected->accessible($user, 'manage');
        $canUpdate = $manage || $selected->accessible($user, 'update', 'diligence.answer');
        $answers = $selected->answers()->orderBy('id')->get();
        $backing = new QuestionnaireBackingQuery($user, $selected, $answers, $canUpdate);
        $details = (new QuestionnaireAnswersQuery($user, $selected, $backing))->rows($answers, $previous, $manage);
        $delivery = new QuestionnaireDeliveryQuery($user, $selected, $backing);

        return $page + [
            'answers' => $details,
            'manage' => $manage,
            'clarification' => $selected->clarification,
            'discrepancies' => $officer ? PrepareQuestionnaire::discrepancies($selected) : [],
            'users' => $officer && $selected->reviewed_at ? $this->senders($selected) : [],
            'assignments' => $manage && ! $selected->reviewed_at ? $this->positions($selected, true) : [],
            'libraryPositions' => $officer && $selected->reviewed_at ? $this->positions($selected, false) : [],
            'positions' => $manage ? Position::options() : [],
            'staffed' => $manage ? Position::staffed([$selected->company_id]) : [],
            'controls' => $canUpdate ? $backing->controls : [],
            'versions' => $backing->available,
            'actions' => $manage ? $this->manageableActions($user, $selected) : [],
            'canCreateAction' => $manage && $user->allows('manage', 'actions', null, $selected->company_id),
            'profiles' => $officer ? $delivery->profiles() : [],
            'packages' => $canUpdate ? $delivery->packages($officer, $details) : [],
            'alerts' => $officer ? $delivery->alerts($answers) : [],
        ];
    }

    /**
     * @param  Collection<int, Questionnaire>  $rows
     * @return Collection<int, covariant array{id: int, company_id: int, title: string, ...}>
     */
    private function records(Collection $rows): Collection
    {
        $companies = Company::query()->whereKey($rows->pluck('company_id'))->pluck('name', 'id');
        $visible = $rows->keyBy('id');

        return $rows->map(fn (Questionnaire $item) => $item->only([
            'id', 'company_id', 'title', 'scope', 'period_from', 'period_until', 'direction', 'recipient', 'reviewed_at',
        ]) + [
            'company' => $companies[$item->company_id],
            'previous_id' => $visible->has($item->previous_id) ? $item->previous_id : null,
        ]);
    }

    /** @return Collection<int, stdClass> */
    private function manageableActions(User $user, Questionnaire $item): Collection
    {
        return DB::table('actions')
            ->where('company_id', $item->company_id)
            ->get(['id', 'name'])
            ->filter(fn ($task) => $user->allows('manage', 'actions', $task->id, $item->company_id))
            ->values();
    }

    /** @return Collection<int, array{id: int, name: string}> */
    private function senders(Questionnaire $item): Collection
    {
        $grants = DB::table('privilege_requests')
            ->whereIn('resource', ['diligence', 'profile', 'permission'])
            ->where('status', 'granted')
            ->select('user_id');

        return Position::eligibleUsers()
            ->with('roles')
            ->where(fn ($query) => $query->whereIn('id', $grants)
                ->orWhereHas('roles', fn ($roles) => $roles->where('name', 'oficial')))
            ->orderBy('name')
            ->get(['id', 'name', 'active', 'expires_at'])
            ->filter(fn (User $user) => $item->canReceive($user, true))
            ->map(fn (User $user) => $user->only('id', 'name'))
            ->values();
    }

    /** @return Collection<int, stdClass> */
    private function positions(Questionnaire $item, bool $forQuestion): Collection
    {
        $assignments = Position::current()->where('a.company_id', $item->company_id);
        $people = Position::eligibleUsers()
            ->with('roles')
            ->whereIn('person_id', (clone $assignments)->select('a.person_id'))
            ->get()
            ->filter(fn (User $user) => $item->canReceive($user, $forQuestion))
            ->pluck('person_id');

        $choices = $assignments->whereIn('a.person_id', $people)
            ->join('positions as c', 'c.id', 'a.position_id')
            ->distinct()
            ->select('c.id', 'c.name');
        if ($forQuestion) {
            $choices->join('areas as s', 's.id', 'a.area_id')
                ->addSelect('a.area_id', 's.name as area')
                ->orderBy('s.name');
        }

        return $choices->orderBy('c.name')->get();
    }
}
