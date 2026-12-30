<?php

namespace App\Extension\Actions;

use App\Extension\Data\ActivityData;
use App\Extension\Data\ImpactData;
use App\Extension\Data\PrivacyIncidentData;
use App\Extension\Data\RetentionData;
use App\Extension\Data\RetentionDecisionData;
use App\Extension\Data\SubjectRequestData;
use App\Extension\Data\SubjectResponseData;
use App\Extension\Models\ActivityVersion;
use App\Extension\Models\ExtensionProof;
use App\Extension\Models\ImpactAssessment;
use App\Extension\Models\PrivacyIncident;
use App\Extension\Models\ProcessingActivity;
use App\Extension\Models\RetentionDecision;
use App\Extension\Models\RetentionRule;
use App\Extension\Models\SubjectRequest;
use App\Extension\Policies\PrivacyPolicy;
use App\Extension\Queries\References;
use App\Extension\Services\Revision;
use App\Identity\Models\Position;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class Privacy
{
    public function save(User $actor, ActivityData $data, ?int $id = null): int
    {
        return DB::transaction(function () use ($actor, $data, $id) {
            $company = $data->company_id;
            if ($id === null) {
                Revision::creating($actor, 'privacy', $company, $data->owner_position_id);
                $record = new ProcessingActivity(['company_id' => $company]);
            } else {
                $record = PrivacyPolicy::get($actor, $id, 'manage', 'privacy.update');
                abort_unless($record->company_id === $company, 403);
                Revision::current($record->version, $data->version);
                Position::require($data->owner_position_id);
            }
            $previous = $record->exists ? $record->versions()->where('version', $record->version)->sole()->details : [];
            $suppliers = array_unique(array_column([...($previous['parties'] ?? []), ...$data->parties], 'supplier_id'));
            (new References($actor, $company))->select('suppliers', $suppliers, true);
            $record->name = $data->name;
            $record->owner_position_id = $data->owner_position_id;

            return Revision::append($actor, $record, $data->except('company_id', 'version')->toArray());
        });
    }

    private function current(ProcessingActivity $record, int $version): ActivityVersion
    {
        Revision::current($record->version, $version);

        return $record->versions()->where('version', $version)->sole();
    }

    public function assess(User $actor, int $id, ImpactData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = PrivacyPolicy::get($actor, $id, 'manage', 'privacy.assess');
            $version = $this->current($record, $data->version);
            Position::require($data->owner_position_id);
            $assessment = ImpactAssessment::create($data->except('version')->toArray() + ['author_id' => $actor->id, 'version_id' => $version->id]);
            Revision::trace($actor, $record->company_id, 'privacy.assessment', 'impact_assessment', $assessment->id, ['version_id' => $version->id]);
        });
    }

    public function retain(User $actor, int $id, RetentionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = PrivacyPolicy::get($actor, $id, 'manage', 'privacy.retain');
            $version = $this->current($record, $data->version);
            Revision::require(in_array($data->category, $version->details['categories'], true), 'category', 'Selecciona una categoría del tratamiento.');
            $rule = RetentionRule::create($data->except('version')->toArray() + ['version_id' => $version->id]);
            Revision::trace($actor, $record->company_id, 'privacy.retention', 'retention_rule', $rule->id, ['version_id' => $version->id]);
        });
    }

    public function dispose(User $actor, int $id, int $item, RetentionDecisionData $data): void
    {
        DB::transaction(function () use ($actor, $id, $item, $data) {
            $record = PrivacyPolicy::get($actor, $id, 'manage', 'privacy.dispose');
            $rule = RetentionRule::whereIn('version_id', $record->versions()->select('id')->getQuery())->find($item);
            abort_unless($rule !== null, 403);
            Revision::require(! $rule->completed_at && $rule->due_on <= today()->toDateString(), 'decision', 'La regla aún no venció o ya se completó.');
            $decision = $rule->decisions()->create($data->except('evidence')->toArray() + ['author_id' => $actor->id, 'previous_due_on' => $rule->due_on, 'proof_id' => ExtensionProof::store($actor, $data->evidence)]);
            $rule->update($decision->decision === 'ampliar' ? ['due_on' => $data->due_on] : ['completed_at' => now()]);
            Revision::trace($actor, $record->company_id, 'privacy.disposition', 'retention_decision', $decision->id, ['rule_id' => $rule->id]);
        });
    }

    public function request(User $actor, int $id, SubjectRequestData $data): int
    {
        return DB::transaction(function () use ($actor, $id, $data) {
            $record = PrivacyPolicy::get($actor, $id);
            PrivacyPolicy::requireCases($actor, $record, $data->activities, 'manage', 'privacy_cases.request');
            Position::require($data->owner_position_id);
            $case = SubjectRequest::query()->firstOrCreate(['company_id' => $record->company_id, 'reference' => $data->reference],
                $data->except('activities')->toArray() + ['author_id' => $actor->id]);
            Revision::require($case->wasRecentlyCreated, 'reference', 'Elige una referencia diferente.');
            $case->activities()->attach($data->activities);
            Revision::trace($actor, $record->company_id, 'privacy.opened', 'subject_request', $case->id);

            return $case->id;
        });
    }

    public function respond(User $actor, int $id, int $item, SubjectResponseData $data): void
    {
        DB::transaction(function () use ($actor, $id, $item, $data) {
            $record = PrivacyPolicy::get($actor, $id);
            $case = SubjectRequest::where('company_id', $record->company_id)->lockForUpdate()->find($item);
            abort_unless($case !== null, 403);
            PrivacyPolicy::requireCases($actor, $record, $case->activities()->pluck('processing_activities.id')->all(), 'manage', 'privacy_cases.respond');
            Revision::require(! $case->delivered_on && $data->delivered_on >= $case->received_on, 'delivered_on', 'Revisa la fecha de recepción y si el expediente sigue abierto.');
            $case->update($data->except('evidence')->toArray() + ['responded_by' => $actor->id, 'proof_id' => ExtensionProof::store($actor, $data->evidence)]);
            Revision::trace($actor, $record->company_id, 'privacy.responded', 'subject_request', $case->id);
        });
    }

    public function incident(User $actor, int $id, PrivacyIncidentData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $record = PrivacyPolicy::get($actor, $id);
            PrivacyPolicy::requireCases($actor, $record, $data->activities, 'manage', 'privacy_cases.incident');
            (new References($actor, $record->company_id))->select('incidents', [$data->incident_id], true);
            $categories = ActivityVersion::query()->join('processing_activities as a', 'a.id', 'record_id')
                ->whereColumn('activity_versions.version', 'a.version')->whereIn('a.id', $data->activities)->get(['details'])
                ->pluck('details.categories')->flatten()->all();
            Revision::require(! array_diff($data->categories, $categories), 'categories', 'Revisa las categorías de los tratamientos afectados.');
            $incident = PrivacyIncident::create($data->except('activities', 'evidence')->toArray() + ['company_id' => $record->company_id,
                'author_id' => $actor->id, 'proof_id' => ExtensionProof::store($actor, $data->evidence)]);
            $incident->activities()->attach($data->activities);
            Revision::trace($actor, $record->company_id, 'privacy.incident', 'privacy_incident', $incident->id);
        });
    }

    public function requestProof(User $actor, int $id, int $item): Response
    {
        $record = PrivacyPolicy::get($actor, $id);
        $case = SubjectRequest::where('company_id', $record->company_id)->find($item);
        abort_unless($case !== null, 403);
        PrivacyPolicy::requireCases($actor, $record, $case->activities()->pluck('processing_activities.id')->all(), 'view', 'privacy_cases.file');

        return ExtensionProof::download($case->proof_id);
    }

    public function incidentProof(User $actor, int $id, int $item): Response
    {
        $record = PrivacyPolicy::get($actor, $id);
        $case = PrivacyIncident::where('company_id', $record->company_id)->find($item);
        abort_unless($case !== null, 403);
        PrivacyPolicy::requireCases($actor, $record, $case->activities()->pluck('processing_activities.id')->all(), 'view', 'privacy_cases.file');
        (new References($actor, $record->company_id))->select('incidents', [$case->incident_id], true);

        return ExtensionProof::download($case->proof_id);
    }

    public function retentionProof(User $actor, int $id, int $item): Response
    {
        $record = PrivacyPolicy::get($actor, $id, 'view', 'privacy.proof');
        $rules = RetentionRule::whereIn('version_id', $record->versions()->select('id')->getQuery())->select('id');

        return ExtensionProof::download(RetentionDecision::whereIn('rule_id', $rules)->find($item)?->proof_id);
    }
}
