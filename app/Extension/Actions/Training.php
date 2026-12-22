<?php

namespace App\Extension\Actions;

use App\Extension\Data\AttemptData;
use App\Extension\Data\AttendanceData;
use App\Extension\Data\CampaignData;
use App\Extension\Data\MaterialData;
use App\Extension\Models\ExtensionProof;
use App\Extension\Models\TrainingAssignment;
use App\Extension\Models\TrainingCampaign;
use App\Extension\Policies\TrainingPolicy;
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
            $people = Position::current()->where('a.company_id', $data->company_id)
                ->when($data->areas || $data->positions, fn ($q) => $q->where(fn ($scope) => $scope
                    ->whereIn('a.area_id', $data->areas)->orWhereIn('a.position_id', $data->positions)))
                ->distinct()->orderBy('a.person_id')->pluck('a.person_id');
            Revision::require($people->isNotEmpty(), 'areas', 'No hay personas vigentes para esta selección.');
            $campaign = new TrainingCampaign($data->except('material')->toArray() + ['author_id' => $actor->id]);
            $id = Revision::append($actor, $campaign, ['material' => $data->material]);
            foreach ($people->chunk(500) as $batch) {
                TrainingAssignment::insert($batch->map(fn ($person) => ['campaign_id' => $id, 'person_id' => $person, 'created_at' => now(), 'updated_at' => now()])->all());
                foreach (Position::eligibleUsers()->whereIn('person_id', $batch)->pluck('id') as $account) {
                    Inbox::send($account, "training.$id", 'Tienes una nueva asignación de capacitación.', "/capacitacion?id=$id");
                }
            }

            return $id;
        });
    }

    public function material(User $actor, int $id, MaterialData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $campaign = TrainingPolicy::get($actor, $id, 'manage');
            Revision::current($campaign->version, $data->version);
            Revision::append($actor, $campaign, ['material' => $data->material]);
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
            $campaign = TrainingPolicy::get($actor, $id, 'manage');
            $entry = TrainingPolicy::individual($actor, $campaign, $item);
            Revision::require(! $entry->attended_at, 'evidence', 'La asistencia ya se registró.');
            $entry->update(['attended_at' => now(), 'recorded_by' => $actor->id, 'proof_id' => ExtensionProof::store($actor, $data->evidence)]);
            $this->qualify($campaign, $entry);
            Revision::trace($actor, $campaign->company_id, 'training.attendance', 'training_assignment', $item);
        });
    }

    public function attempt(User $actor, int $id, int $item, AttemptData $data): void
    {
        DB::transaction(function () use ($actor, $id, $item, $data) {
            $campaign = TrainingPolicy::get($actor, $id, 'manage');
            $entry = TrainingPolicy::individual($actor, $campaign, $item);
            Revision::current($campaign->version, $data->version);
            Revision::require($campaign->minimum_score !== null, 'score', 'Esta campaña no exige evaluación.');
            $attempt = $entry->attempts()->create(['score' => $data->score, 'author_id' => $actor->id, 'proof_id' => ExtensionProof::store($actor, $data->evidence),
                'passed' => $data->score >= $campaign->minimum_score, 'material_id' => $campaign->versions()->where('version', $campaign->version)->sole()->id]);
            $this->qualify($campaign, $entry);
            Revision::trace($actor, $campaign->company_id, 'training.attempt', 'training_attempt', $attempt->id, ['assignment_id' => $item]);
        });
    }

    private function qualify(TrainingCampaign $campaign, TrainingAssignment $entry): void
    {
        if (! $entry->passed_at && (! $campaign->attendance_required || $entry->attended_at)
            && ($campaign->minimum_score === null || $entry->attempts()->where('passed', true)->exists())) {
            $entry->update(['passed_at' => now()]);
        }
    }

    public function certificate(User $actor, int $id, int $item): Response
    {
        $campaign = TrainingPolicy::get($actor, $id);
        $entry = TrainingPolicy::individual($actor, $campaign, $item);
        abort_unless($entry->passed_at !== null, 403);
        $participant = DB::table('people')->where('id', $entry->person_id)->value('name');
        $company = DB::table('companies')->where('id', $campaign->company_id)->value('name');
        Revision::trace($actor, $campaign->company_id, 'training.certificate', 'training_assignment', $item);

        return response()->view('extension.certificate', [
            'participant' => $participant, 'company' => $company, 'campaign' => $campaign->name, 'date' => substr($entry->passed_at, 0, 10), 'id' => $item,
        ], 200, ['Content-Disposition' => 'attachment; filename="certificado-'.$item.'.html"', 'Cache-Control' => 'private, no-store']);
    }

    public function proof(User $actor, int $id, int $item, ?int $event = null): Response
    {
        $entry = TrainingPolicy::individual($actor, TrainingPolicy::get($actor, $id), $item);

        return ExtensionProof::download($event === null ? $entry->proof_id : $entry->attempts()->find($event)?->proof_id);
    }
}
