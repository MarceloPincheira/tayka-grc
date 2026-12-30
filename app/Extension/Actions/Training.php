<?php

namespace App\Extension\Actions;

use App\Extension\Data\AttemptData;
use App\Extension\Data\AttendanceData;
use App\Extension\Data\CampaignData;
use App\Extension\Data\MaterialData;
use App\Extension\Data\QuizAnswersData;
use App\Extension\Models\ExtensionProof;
use App\Extension\Models\TrainingAssignment;
use App\Extension\Models\TrainingCampaign;
use App\Extension\Policies\TrainingPolicy;
use App\Extension\Queries\TrainingRoster;
use App\Extension\Services\CourseContent;
use App\Extension\Services\Revision;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Inbox;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class Training
{
    public function create(User $actor, CampaignData $data): int
    {
        return DB::transaction(function () use ($actor, $data) {
            Revision::creating($actor, 'training', $data->company_id, $data->owner_position_id);
            Revision::require($data->attendance_required || $data->minimum_score !== null, 'minimum_score', 'Define asistencia obligatoria o un puntaje mínimo.');
            foreach (['positions', 'areas'] as $field) {
                Revision::require(DB::table($field)->whereIn('id', $data->{$field})->count() === count($data->{$field}), $field, 'Revisa el catálogo elegido.');
            }
            $campaign = new TrainingCampaign($data->except('material', 'video_url', 'presentation', 'quiz')->toArray() + ['author_id' => $actor->id]);
            $id = Revision::append($actor, $campaign, CourseContent::prepare($actor, $campaign, $data));
            Revision::require($this->enroll($campaign) > 0, 'areas', 'No hay personas vigentes para esta selección.');

            return $id;
        });
    }

    public function sync(User $actor, int $id, int $version): int
    {
        return DB::transaction(function () use ($actor, $id, $version) {
            $campaign = TrainingPolicy::get($actor, $id, 'manage', 'training.roster');
            Revision::current($campaign->version, $version);
            $count = $this->enroll($campaign);
            if ($count) {
                Revision::trace($actor, $campaign->company_id, 'training.enroll', 'training_campaign', $id, ['added' => $count]);
            }

            return $count;
        });
    }

    private function enroll(TrainingCampaign $campaign): int
    {
        $id = $campaign->id;
        $people = TrainingRoster::missing($campaign)->orderBy('a.person_id')->pluck('a.person_id');
        foreach ($people->chunk(500) as $batch) {
            TrainingAssignment::insert($batch->map(fn ($person) => ['campaign_id' => $id, 'person_id' => $person, 'created_at' => now(), 'updated_at' => now()])->all());
            foreach (Position::eligibleUsers()->whereIn('person_id', $batch)->pluck('id') as $account) {
                Inbox::send($account, "training.$id", 'Tienes una nueva asignación de capacitación.', "/capacitacion?id=$id&scope=mine");
            }
        }

        return $people->count();
    }

    public function material(User $actor, int $id, MaterialData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $campaign = TrainingPolicy::get($actor, $id, 'manage', 'training.material');
            Revision::current($campaign->version, $data->version);
            Revision::append($actor, $campaign, CourseContent::prepare($actor, $campaign, $data));
            $campaign->assignments()->whereNull('passed_at')->update(['read_at' => null]);
        });
    }

    public function read(User $actor, int $id, int $item, int $version): void
    {
        DB::transaction(function () use ($actor, $id, $item, $version) {
            $campaign = TrainingPolicy::visible($actor)->lockForUpdate()->find($id);
            abort_unless($campaign !== null, 403);
            $entry = TrainingPolicy::individual($actor, $campaign, $item, true);
            Revision::current($campaign->version, $version);
            if (! $entry->read_at) {
                $entry->update(['read_at' => now()]);
                Revision::trace($actor, $campaign->company_id, 'training.read', 'training_assignment', $item, ['version' => $campaign->version]);
            }
        });
    }

    public function attendance(User $actor, int $id, int $item, AttendanceData $data): void
    {
        DB::transaction(function () use ($actor, $id, $item, $data) {
            $campaign = TrainingPolicy::get($actor, $id, 'manage', 'training.attendance');
            $entry = TrainingPolicy::individual($actor, $campaign, $item);
            Revision::current($campaign->version, $data->version);
            Revision::require($campaign->starts_on <= today()->toDateString(), 'evidence', 'La capacitación aún no comienza.');
            Revision::require(! $entry->attended_at, 'evidence', 'La asistencia ya se registró.');
            $entry->update(['attended_at' => now(), 'recorded_by' => $actor->id, 'proof_id' => ExtensionProof::store($actor, $data->evidence)]);
            $this->qualify($campaign, $entry);
            Revision::trace($actor, $campaign->company_id, 'training.attendance', 'training_assignment', $item);
        });
    }

    public function attempt(User $actor, int $id, int $item, AttemptData $data): void
    {
        DB::transaction(function () use ($actor, $id, $item, $data) {
            $campaign = TrainingPolicy::get($actor, $id, 'manage', 'training.assess');
            $entry = TrainingPolicy::individual($actor, $campaign, $item);
            Revision::current($campaign->version, $data->version);
            Revision::require($campaign->starts_on <= today()->toDateString(), 'score', 'La capacitación aún no comienza.');
            Revision::require($campaign->minimum_score !== null, 'score', 'Esta campaña no exige evaluación.');
            $material = $campaign->currentMaterial();
            Revision::require(empty($material->details['quiz']), 'score', 'Cada participante debe responder el cuestionario en su cuenta.');
            $attempt = $entry->attempts()->create(['score' => $data->score, 'author_id' => $actor->id, 'proof_id' => ExtensionProof::store($actor, $data->evidence),
                'passed' => $data->score >= $campaign->minimum_score, 'material_id' => $material->id]);
            $this->qualify($campaign, $entry);
            Revision::trace($actor, $campaign->company_id, 'training.attempt', 'training_attempt', $attempt->id, ['assignment_id' => $item]);
        });
    }

    public function answer(User $actor, int $id, int $item, QuizAnswersData $data): void
    {
        DB::transaction(function () use ($actor, $id, $item, $data) {
            $campaign = TrainingPolicy::visible($actor)->lockForUpdate()->find($id);
            abort_unless($campaign !== null, 403);
            $entry = TrainingPolicy::individual($actor, $campaign, $item, true);
            Revision::current($campaign->version, $data->version);
            Revision::require($campaign->starts_on <= today()->toDateString(), 'answers', 'La capacitación aún no comienza.');
            $material = $campaign->currentMaterial();
            Revision::require(! $entry->passed_at && ! $entry->attempts()->where('material_id', $material->id)->where('passed', true)->exists(), 'answers', 'Ya aprobaste esta evaluación.');
            [$score, $proof] = CourseContent::grade($actor, $material, $data);
            $attempt = $entry->attempts()->create(['score' => $score, 'author_id' => $actor->id, 'proof_id' => $proof,
                'passed' => $score >= $campaign->minimum_score, 'material_id' => $material->id]);
            $this->qualify($campaign, $entry);
            Revision::trace($actor, $campaign->company_id, 'training.quiz', 'training_attempt', $attempt->id, ['assignment_id' => $item, 'version' => $campaign->version]);
        });
    }

    public function presentation(User $actor, int $id, int $version): Response
    {
        $campaign = TrainingPolicy::get($actor, $id);
        abort_unless($version === $campaign->version || $actor->allows('view', 'training', $id, $campaign->company_id), 403);
        $material = $campaign->versions()->where('version', $version)->firstOrFail();
        abort_unless(isset($material->details['presentation_id']), 404);

        return ExtensionProof::download($material->details['presentation_id']);
    }

    private function qualify(TrainingCampaign $campaign, TrainingAssignment $entry): void
    {
        if (! $entry->passed_at && (! $campaign->attendance_required || $entry->attended_at)
            && ($campaign->minimum_score === null || $entry->attempts()->where('passed', true)->where('material_id', $campaign->currentMaterial()->id)->exists())) {
            $entry->update(['passed_at' => now()]);
        }
    }

    public function proof(User $actor, int $id, int $item, ?int $event = null): Response
    {
        $entry = TrainingPolicy::individual($actor, TrainingPolicy::get($actor, $id), $item, operation: 'training.file');

        return $event === null
            ? ExtensionProof::download($entry->proof_id, 'asistencia')
            : ExtensionProof::download($entry->attempts()->find($event)?->proof_id, 'evaluacion');
    }
}
