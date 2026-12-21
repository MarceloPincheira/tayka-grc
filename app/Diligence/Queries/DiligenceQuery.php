<?php

namespace App\Diligence\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Diligence\Actions\PrepareQuestionnaire;
use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\Backing;
use App\Diligence\Services\PackageArchive;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Queries\RiskQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class DiligenceQuery
{
    private function senders(Questionnaire $item): Collection
    {
        $grants = DB::table('privilege_requests')->where('resource', 'diligence')
            ->where('status', 'granted')->select('user_id');

        return Position::eligibleUsers()->with('roles')
            ->where(fn ($q) => $q->whereIn('id', $grants)->orWhereHas('roles', fn ($roles) => $roles->where('name', 'oficial')))
            ->orderBy('name')->get(['id', 'name', 'active', 'expires_at'])
            ->filter(fn (User $user) => $item->canReceive($user, true))
            ->map(fn (User $user) => $user->only('id', 'name'))->values();
    }

    /** Se comprueban los permisos una vez por titular antes de agrupar los cargos visibles. */
    private function positions(Questionnaire $item, bool $forQuestion): Collection
    {
        $assignments = Position::current()->where('a.company_id', $item->company_id);
        $people = Position::eligibleUsers()->with('roles')
            ->whereIn('person_id', (clone $assignments)->select('a.person_id'))->get()
            ->filter(fn (User $user) => $item->canReceive($user, $forQuestion))->pluck('person_id');
        $choices = $assignments->whereIn('a.person_id', $people)->join('positions as c', 'c.id', 'a.position_id')
            ->distinct()->select('c.id', 'c.name');
        if ($forQuestion) {
            $choices->join('areas as s', 's.id', 'a.area_id')->addSelect('a.area_id', 's.name as area')->orderBy('s.name');
        }

        return $choices->orderBy('c.name')->get();
    }

    public function page(User $user, ?int $id): array
    {
        $companies = Scope::companies($user, 'diligence');
        $officer = $user->hasRole('oficial');
        $rows = Questionnaire::orderByDesc('id')->get()->filter(fn (Questionnaire $q) => $q->accessible($user))->values();
        abort_unless($rows->isNotEmpty() || $companies->isNotEmpty() || $user->allows('view', 'diligence'), 403);
        $item = $id ? $rows->firstWhere('id', $id) : null;
        abort_if($id && ! $item, 403);
        $companyNames = DB::table('companies')->whereIn('id', $rows->pluck('company_id'))->pluck('name', 'id');
        $visible = $rows->keyBy('id');
        $records = $rows->map(fn ($q) => $q->only(['id', 'company_id', 'title', 'scope', 'period_from', 'period_until', 'direction', 'recipient', 'reviewed_at']) +
            ['company' => $companyNames[$q->company_id], 'previous_id' => $visible->has($q->previous_id) ? $q->previous_id : null]);
        $page = ['officer' => $officer, 'actor' => $user->id, 'companies' => Scope::companies($user, 'diligence', 'manage'), 'records' => $records, 'selected' => $id];
        if (! $item) {
            return $page;
        }
        $manage = $item->accessible($user, 'manage');
        $answers = Answer::where('questionnaire_id', $id)->orderBy('id')->get();
        $ownerNames = Position::options($answers->pluck('owner_position_id')->filter()->unique()->all())->pluck('name', 'id');
        $options = $manage || $item->accessible($user, 'update');
        $library = DB::table('diligence_library as l')->join('diligence_answers as a', 'a.id', 'l.answer_id')
            ->join('diligence_questionnaires as q', 'q.id', 'a.questionnaire_id')
            ->leftJoin('positions as p', 'p.id', 'l.owner_position_id')
            ->where(fn ($q) => $q->where('q.company_id', $item->company_id)->orWhere('l.scope', 'corporativo'))
            ->where('q.direction', $item->direction)->whereIn('a.question', $answers->pluck('question'))
            ->orderByDesc('l.id')->get(['l.id', 'l.answer_id', 'l.scope', 'l.invalidated_at', 'p.name as owner', 'a.question', 'a.answer', 'a.versions', 'a.controls', 'q.company_id']);
        $suggestions = $library->filter(fn ($row) => ! $row->invalidated_at && ! Backing::expired(json_decode($row->versions, true)));
        $available = $options ? Backing::versions($user, $item->company_id) : [];
        $controls = DB::table('controls')->get(['id', 'name'])->filter(fn ($c) => $user->allows('view', 'control', $c->id, $item->company_id))->values();
        $controlIds = $controls->pluck('id')->all();
        $readable = DocumentPolicy::permitted($user, $answers->pluck('versions')->flatten());
        $visibleFiles = fn (array $ids) => array_values(array_filter($ids, fn ($id) => isset($readable[$id])));
        $visibleControls = fn (array $ids) => array_values(array_intersect($ids, $controlIds));
        $previous = $visible->has($item->previous_id) ? Answer::where('questionnaire_id', $item->previous_id)->pluck('question', 'id') : collect();
        $items = $answers->map(function (Answer $a) use ($item, $user, $manage, $suggestions, $library, $available, $previous, $visibleFiles, $visibleControls, $ownerNames, $readable) {
            $actions = RiskQuery::actions()->join('action_origins as o', 'actions.id', 'o.action_id')
                ->join('action_commitments as c', 'actions.id', 'c.action_id')
                ->where(['o.origin_type' => 'answer', 'o.origin_id' => $a->id, 'c.recipient' => $item->recipient, 'actions.company_id' => $item->company_id])
                ->addSelect('c.due_on as external_due')->get()->filter(fn ($task) => $user->allows('view', 'actions', $task->id, $item->company_id))->values();
            $versions = $visibleFiles($a->versions);
            $stale = Backing::expired($versions);
            $replacements = [];
            if ($stale && $available) {
                $docs = DB::table('document_versions')->whereIn('id', $stale)->pluck('document_id', 'id');
                $current = DB::table('document_versions')->whereIn('id', array_column($available, 'id'))->whereIn('document_id', $docs)->pluck('id', 'document_id');
                foreach ($docs as $old => $document) {
                    if ($current->has($document)) {
                        $replacements[] = ['from' => $old, 'to' => $current[$document]];
                    }
                }
            }
            $choices = $suggestions->where('question', $a->question)->where('answer_id', '!=', $a->id)
                ->map(fn ($s) => ['id' => $s->id, 'scope' => $s->scope, 'answer' => $s->answer,
                    'versions' => $s->company_id === $item->company_id ? array_values(array_intersect(json_decode($s->versions, true), array_column($available, 'id'))) : [],
                    'controls' => $s->company_id === $item->company_id ? $visibleControls(json_decode($s->controls, true)) : []])->values();

            $published = $library->where('answer_id', $a->id);

            return $a->only(['id', 'code', 'question', 'comparison', 'answer', 'metric', 'value', 'answered_at', 'owner_position_id', 'due_on']) + [
                'versions' => $versions, 'controls' => $visibleControls($a->controls),
                'previewable_versions' => array_values(array_filter($versions, fn ($id) => $readable[$id]['previewable'])),
                'owner' => $ownerNames->get($a->owner_position_id) ?? ($a->owner_id ? 'Cargo pendiente' : null),
                'area' => $a->area_id ? DB::table('areas')->where('id', $a->area_id)->value('name') : null,
                'area_id' => $manage && ! $item->reviewed_at ? $a->area_id : null,
                'editable' => ! $item->reviewed_at && ($manage || $item->canAnswer($user, $a)),
                'suggestions' => $choices, 'stale' => $stale, 'actions' => $actions,
                'previous_question' => $previous->get($a->previous_id),
                'published' => $published->pluck('scope')->values(), 'libraryOwners' => $published->pluck('owner', 'scope'), 'replacements' => $replacements,
            ];
        });
        $profiles = $officer ? DB::table('diligence_profiles')->where(['company_id' => $item->company_id, 'recipient' => $item->recipient])->latest('id')->get()
            ->map(fn ($p) => ['name' => $p->name, 'id' => $p->id, 'fields' => json_decode($p->fields, true),
                'exclude_codes' => json_decode($p->exclude_codes, true), 'exclude_versions' => json_decode($p->exclude_versions, true),
                'redactions' => json_decode(Crypt::decryptString($p->redactions), true)]) : [];
        $packages = DB::table('diligence_packages as p')->join('users as u', 'u.id', 'p.authorized_by')->join('users as s', 's.id', 'p.sender_id')
            ->when(! $options, fn ($q) => $q->whereIn('p.id', []))
            ->where('p.questionnaire_id', $id)->when(! $officer, fn ($q) => $q->where('p.sender_id', $user->id))->orderByDesc('p.id')
            ->get(['p.id', 'p.questionnaire_id', 'p.profile_id', 'p.created_at', 'p.downloaded_at', 'p.sent_at', 'p.confirmed_by', 'p.sender_id', 'p.recipient', 'p.versions', 'p.answer_ids', 'u.name as authorized', 's.name as sender'])
            ->each(function ($package) use ($user, $item, $items, $visibleFiles) {
                try {
                    [$package->available, $package->repeatable] = (new PackageArchive)->access($user, $item, $package);
                } catch (HttpExceptionInterface $denied) {
                    if ($denied->getStatusCode() !== 403) {
                        throw $denied;
                    }
                    $package->available = $package->repeatable = false;
                }
                $package->versions = $visibleFiles(json_decode($package->versions, true));
                $package->stale = $items->whereIn('id', json_decode($package->answer_ids, true))->pluck('stale')->flatten()->unique()->values();
                unset($package->answer_ids, $package->confirmed_by);
            });
        $alerts = $officer ? DB::table('diligence_alerts as l')->join('diligence_packages as p', 'p.id', 'l.package_id')
            ->whereIn('l.version_id', $answers->pluck('versions')->flatten())->orderByDesc('l.id')
            ->get(['p.recipient', 'p.sent_at', 'p.questionnaire_id', 'l.version_id', 'l.package_id']) : [];

        $canCreateAction = $manage && $user->allows('manage', 'actions', null, $item->company_id);

        return $page + [
            'answers' => $items, 'manage' => $manage, 'clarification' => $item->clarification,
            'discrepancies' => $officer ? PrepareQuestionnaire::discrepancies($item) : [],
            'users' => $officer && $item->reviewed_at ? $this->senders($item) : [],
            'assignments' => $manage && ! $item->reviewed_at ? $this->positions($item, true) : [],
            'libraryPositions' => $officer && $item->reviewed_at ? $this->positions($item, false) : [],
            'positions' => $manage ? Position::options() : [],
            'staffed' => $manage ? Position::staffed([$item->company_id]) : [],
            'controls' => $options ? $controls : [],
            'versions' => $available,
            'actions' => $manage ? DB::table('actions')->where('company_id', $item->company_id)->get(['id', 'name'])
                ->filter(fn ($task) => $user->allows('manage', 'actions', $task->id, $item->company_id))->values() : [],
            'canCreateAction' => $canCreateAction,
            'profiles' => $profiles, 'packages' => $packages, 'alerts' => $alerts,
        ];
    }
}
