<?php

namespace App\Support\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Queries\DocumentReadingBatch;
use App\Compliance\Services\EvidenceNotices;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\PackageArchive;
use App\Extension\Policies\TrainingPolicy;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Workspace\Queries\CommunicationQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class NoticeVisibility
{
    /**
     * Conserva los índices originales. La clave del evento identifica su origen, nunca el enlace ni el texto.
     *
     * @param  Collection<int, covariant string>  $keys
     * @return Collection<int, covariant string>
     */
    public static function filter(User $user, Collection $keys): Collection
    {
        if (! $user->enabled()) {
            return collect();
        }
        $officer = $user->hasRole('oficial');
        $visible = [];
        $groups = [];
        foreach ($keys as $index => $key) {
            if (str_starts_with($key, 'operacion.')) {
                $operation = explode('.', $key);
                $visible[$index] = $officer;
                if (($operation[1] ?? null) === 'accion') {
                    $action = DB::table('actions')->find((int) ($operation[2] ?? 0));
                    $visible[$index] = is_object($action) && $user->allows('view', 'actions', $action->id, $action->company_id);
                }

                continue;
            }
            $parts = explode('.', $key);
            $kind = $parts[0];
            if (count($parts) === 1) {
                // Avisos personales sin recurso asociado.
                $visible[$index] = true;

                continue;
            }
            if (in_array($kind, ['security', 'person', 'evaluacion', 'decision', 'compromiso', 'entrega', 'suplencia', 'version'], true)) {
                $visible[$index] = $officer;

                continue;
            }
            $offset = ctype_digit($parts[1]) ? 1 : 2;
            if (! ctype_digit($parts[$offset] ?? '')) {
                continue;
            }
            $type = $offset === 1 ? $kind : "$kind.$parts[1]";
            if ($kind === 'privilege' && isset($parts[2])) {
                $type = 'privilege.personal';
            }
            $groups[$type][$index] = (int) $parts[$offset];
        }
        foreach ($groups as $type => $entries) {
            $allowed = self::resources($user, $type, array_unique(array_values($entries)));
            foreach ($entries as $index => $id) {
                if ($type === 'evidence.batch') {
                    // En una misma serie pueden coexistir varias filiales y responsables por período.
                    $visible[$index] = $allowed->has($keys[$index]);

                    continue;
                }
                if (! $allowed->has($id)) {
                    continue;
                }
                // Un cambio de responsable o fecha invalida la asignación anterior.
                $visible[$index] = $type !== 'pregunta'
                    || (is_object($allowed[$id]) && $keys[$index] === "pregunta.$id.$user->id.".$allowed[$id]->due_on);
            }
        }

        return $keys->filter(fn ($key, $index) => $visible[$index] ?? false);
    }

    /**
     * Una consulta por conjunto de orígenes, además de las políticas específicas por registro.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int|string, covariant int|object>
     */
    private static function resources(User $user, string $type, array $ids): Collection
    {
        $officer = $user->hasRole('oficial');

        return match ($type) {
            'training' => TrainingPolicy::personal($user)->whereIn('id', $ids)->pluck('id', 'id'),
            'revision' => self::managedVersions($user)->join('review_schedules as rs', 'rs.version_id', 'v.id')
                ->whereIntegerInRaw('v.id', $ids)->where('rs.owner_id', $user->id)->pluck('v.id', 'v.id'),
            'voto' => ! $user->hasRole('comite') ? collect() : DB::table('committee_topics')->whereIntegerInRaw('id', $ids)
                ->whereIn('status', ['votacion', 'pendiente_criterio'])->where('deadline', '>', now())->whereNull('resolved_at')
                ->whereJsonContains('electorate', $user->id)
                ->whereNotIn('id', DB::table('committee_votes')->where('user_id', $user->id)->select('topic_id'))
                ->pluck('id', 'id'),
            'lectura', 'policy.approved', 'annex.approved', 'procedure.approved' => self::documents($user, $type, $ids),
            'evidence.batch' => EvidencePolicy::ownedBy($user)->whereIntegerInRaw('r.schedule_id', $ids)->distinct()
                ->get(['r.schedule_id', 'r.period_from', 'r.company_id', 'r.owner_position_id'])->keyBy(fn ($batch) => EvidenceNotices::batchKey($batch)),
            'evidence.review', 'evidence.damaged' => EvidencePolicy::ownedBy($user)->join('documents as d', 'r.id', 'd.request_id')
                ->join('document_versions as v', 'd.id', 'v.document_id')->whereIntegerInRaw('v.id', $ids)->pluck('v.id', 'v.id'),
            'evidence.late', 'evidence.expired', 'evidence.paused', 'evidence.vacant' => $officer ? collect($ids)->flip() : collect(),
            'extension.review' => EvidencePolicy::ownedBy($user)->join('evidence_events as e', 'r.id', 'e.request_id')
                ->whereIntegerInRaw('e.id', $ids)->where('e.kind', 'extension')->pluck('e.id', 'e.id'),
            'extension.request' => DB::table('evidence_events as e')->join('evidence_requests as r', 'r.id', 'e.request_id')
                ->whereIntegerInRaw('e.id', $ids)->where('e.kind', 'extension')->get(['e.id as event_id', 'e.approved', 'e.author_id', 'r.*'])
                ->filter(fn ($task) => $task->approved === null && $task->status !== 'approved' && EvidencePolicy::extend($user, $task)
                    && EvidencePolicy::segregated($user, $task->company_id, $task->author_id))->keyBy('event_id'),
            'privilege' => ! $officer ? collect() : DB::table('privilege_requests')->whereIntegerInRaw('id', $ids)
                ->whereIn('status', ['pending', 'verification'])->pluck('id', 'id'),
            'privilege.personal' => DB::table('privilege_requests')->whereIntegerInRaw('id', $ids)->where('user_id', $user->id)->pluck('id', 'id'),
            'slack' => DB::table('discussion_entries')->whereIntegerInRaw('id', $ids)->where('user_id', $user->id)->where('kind', 'slack')
                ->get(['id', 'company_id', 'resource', 'object_id'])
                ->filter(fn ($row) => $user->allows('view', 'communication', null, $row->company_id)
                    && CommunicationQuery::hasTopic($user, $row->company_id, $row->resource, $row->object_id))
                ->keyBy('id'),
            'pregunta', 'biblioteca' => self::diligence($user, $type, $ids),
            'paquete' => DB::table('diligence_packages')->whereIntegerInRaw('id', $ids)->where('sender_id', $user->id)
                ->whereNull('sent_at')->get()->filter(function ($package) use ($user) {
                    try {
                        (new PackageArchive)->authorized($user, $package);

                        return true;
                    } catch (HttpExceptionInterface $denied) {
                        if ($denied->getStatusCode() !== 403) {
                            throw $denied;
                        }

                        return false;
                    }
                })->keyBy('id'),
            default => collect(),
        };
    }

    /** Versiones documentales confirmadas que la cuenta puede gestionar y consultar. */
    public static function managedVersions(User $user): Builder
    {
        return DocumentPolicy::versions()->whereNull('doc.request_id')->whereColumn('v.company_id', 'doc.company_id')
            ->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at')
            ->when(! $user->allows('manage', 'document'), fn ($q) => $q
                ->whereExists(AccessPolicy::scopedGrants($user, 'manage', 'document', 'v.document_id', 'v.company_id')));
    }

    /**
     * @param  array<int,int>  $ids
     * @return Collection<int,\stdClass>
     */
    private static function documents(User $user, string $type, array $ids): Collection
    {
        $query = $type === 'lectura' ? DocumentPolicy::current()
            : DocumentPolicy::versions()->whereNull('doc.request_id')->where('doc.kind', explode('.', $type)[0]);
        $versions = $query->whereColumn('v.company_id', 'doc.company_id')->whereIntegerInRaw('v.id', $ids)->get();
        $access = new DocumentReadingBatch(collect([$user]), $versions);

        return $versions->filter(fn ($version) => ($grant = $access->granted($user, $version))
            && ($type !== 'lectura' || DocumentPolicy::deadline($user, $version, $grant, $access)))->keyBy('id');
    }

    /**
     * @param  'pregunta'|'biblioteca'  $type
     * @param  array<int, int>  $ids
     * @return Collection<int|string, \stdClass>
     */
    private static function diligence(User $user, string $type, array $ids): Collection
    {
        $source = match ($type) {
            'pregunta' => DB::table('diligence_answers as t')->addSelect('t.due_on', 't.area_id'),
            'biblioteca' => DB::table('diligence_library as t')->join('diligence_answers as a', 'a.id', 't.answer_id'),
        };

        $rows = $source->join('diligence_questionnaires as q', 'q.id', $type === 'biblioteca' ? 'a.questionnaire_id' : 't.questionnaire_id')
            ->whereIntegerInRaw('t.id', $ids)
            ->whereExists(Position::assignmentsFor($user)->whereColumn('a.company_id', 'q.company_id')
                ->whereColumn('a.position_id', 't.owner_position_id'))
            ->addSelect('t.id', 't.owner_position_id', 'q.id as questionnaire_id', 'q.company_id')->get();
        if ($type === 'biblioteca') {
            return $rows->filter(fn ($row) => $user->allows('view', 'diligence', $row->questionnaire_id, $row->company_id))->keyBy('id');
        }
        $forms = Questionnaire::whereKey($rows->pluck('questionnaire_id')->unique()->all())->get(['id', 'company_id'])->keyBy('id');
        $allowed = [];

        return $rows->filter(function ($row) use ($forms, $user, &$allowed) {
            if (! $row->area_id || ! $forms->has($row->questionnaire_id)) {
                return false;
            }

            return $allowed[$row->questionnaire_id][$row->area_id][$row->owner_position_id]
                ??= $forms[$row->questionnaire_id]->assignedTo($user, $row->area_id, $row->owner_position_id);
        })->keyBy('id');
    }
}
