<?php

namespace App\Assistance\Services;

use App\Assistance\Models\LocalSession;
use App\Assistance\Policies\IntakePolicy;
use App\Assistance\Policies\LocalPolicy;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\ExtractDocumentText;
use App\Diligence\Models\Answer;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\Backing;
use App\Extension\Models\ExtensionProof;
use App\Extension\Policies\TrainingPolicy;
use App\Models\User;
use App\Review\Queries\DocumentReview;
use App\Review\Services\ReviewAssistant;
use App\Support\Services\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class SharedContent
{
    public function __construct(private LocalPolicy $policy, private ReviewAssistant $review) {}

    /** @return array<string,mixed> */
    public function preview(User $actor, LocalSession $session, string $type, int $id): array
    {
        abort_unless($this->policy->classes($actor, $session, 'content') !== [], 403);
        if ($type === 'source') {
            $source = IntakePolicy::source($actor, $id);
            $source->bytes();
            $result = ['company_id' => IntakePolicy::batch($actor, $source->batch_id)->company_id, 'classification' => 'restricted', 'version' => $source->sha256, 'text' => implode("\n", array_column($source->details['pages'] ?? [], 'text'))];
        } elseif ($type === 'training') {
            $this->policy->require($actor, $session, 'content', 'restricted');
            $campaign = TrainingPolicy::get($actor, $id, 'manage');
            $details = $campaign->currentMaterial()->details;
            $text = $details['material'];
            if (isset($details['presentation_id'])) {
                $bytes = ExtensionProof::findOrFail($details['presentation_id'])->verified();
                abort_if($bytes === null, 409);
                [$slides] = app(ExtractDocumentText::class)->extract(ExtractDocumentText::PDF, $bytes);
                $text .= "\n\n".$slides;
            }
            $result = ['company_id' => $campaign->company_id, 'classification' => 'restricted', 'version' => (string) $campaign->version, 'text' => $text];
        } elseif ($type === 'answer') {
            $answer = Answer::findOrFail($id);
            $form = Questionnaire::findOrFail($answer->questionnaire_id);
            abort_unless($form->accessible($actor) && $form->reviewed_at && $answer->answer && ! Backing::expired($answer->versions), 403);
            $result = ['company_id' => $form->company_id, 'classification' => 'restricted', 'version' => (string) $form->reviewed_at, 'text' => $answer->answer];
        } elseif (in_array($type, ['evidence', 'document'], true)) {
            $version = Backing::current($id);
            abort_unless($version && DocumentPolicy::download($actor, $version) && ($type === 'evidence') === boolval($version->request_id), 403);
            $result = ['company_id' => $version->company_id, 'classification' => $version->classification ?? 'restricted', 'version' => (string) $version->number, 'text' => DocumentReview::text($version)];
        } else {
            $result = $this->review->share($actor, $type, $id);
        }
        $this->policy->require($actor, $session, 'content', $result['classification']);
        $revision = IntakePlan::hash([$session->id, $type, $id, $result]);

        return $result + compact('type', 'id', 'revision') + ['connection' => $session->id, 'client' => $session->client, 'destination' => $session->destination];
    }

    /** @param array<string,mixed> $data */
    public function approve(User $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            $session = LocalSession::where('user_id', $actor->id)->lockForUpdate()->findOrFail($data['connection']);
            $preview = $this->preview($actor, $session, $data['type'], $data['id']);
            abort_unless(hash_equals($preview['revision'], $data['revision']), 409);
            abort_unless(str_contains($preview['text'], $data['fragment']), 422);
            $id = DB::table('local_fragments')->insertGetId(['session_id' => $session->id, 'type' => $data['type'], 'source_id' => $data['id'], 'revision' => $preview['revision'], 'fragment' => Crypt::encryptString($data['fragment']), 'created_at' => now()]);
            Audit::record('local.share', 'local_fragment', $id, ['session' => $session->id, 'client' => $session->client, 'resource' => $data['type'], 'id' => $data['id']]);
        });
    }

    public function cancel(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $ok = DB::table('local_fragments')->where('id', $id)->whereNull('sent_at')->whereNull('cancelled_at')->whereIn('session_id', LocalSession::where('user_id', $actor->id)->select('id'))->update(['cancelled_at' => now()]);
            abort_unless($ok === 1, 404);
            Audit::record('local.cancelled', 'local_fragment', $id);
        });
    }

    /** @return array<string,mixed> */
    public function fragment(User $actor, LocalSession $session, int $id, bool $deliver = false): array
    {
        $entry = DB::table('local_fragments')->where(['id' => $id, 'session_id' => $session->id])->whereNull('cancelled_at')->lockForUpdate()->first();
        abort_unless($entry && ($deliver ? (! $entry->sent_at && now()->subMinutes(15)->lt($entry->created_at)) : $entry->sent_at), 403);
        $preview = $this->preview($actor, $session, $entry->type, $entry->source_id);
        abort_unless(hash_equals($entry->revision, $preview['revision']), 403);
        if ($deliver) {
            DB::table('local_fragments')->where('id', $id)->update(['sent_at' => now()]);
        }

        return Arr::only($preview, ['type', 'id', 'company_id', 'classification', 'version']) + ['fragment' => Crypt::decryptString($entry->fragment)];
    }
}
