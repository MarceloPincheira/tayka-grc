<?php

namespace App\Extension\Actions;

use App\Extension\Data\CertificateVerificationData;
use App\Extension\Policies\TrainingPolicy;
use App\Extension\Services\Revision;
use App\Extension\Services\TrainingCertificatePdf;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class TrainingCertificate
{
    public function __construct(private readonly TrainingCertificatePdf $renderer) {}

    public function download(User $actor, int $id, int $item, bool $pdf): Response
    {
        $certificate = $this->certificate($actor, $id, $item);
        $file = $pdf ? 'certificado-'.$certificate['reference'].'.pdf' : 'certificado-'.$item.'.html';
        $html = view($pdf ? 'extension.certificate-pdf' : 'extension.certificate', $certificate)->render();
        $bytes = $pdf ? $this->renderer->render($html) : $html;
        Revision::trace($actor, $certificate['company_id'], 'training.certificate', 'training_assignment', $item, [
            'campaign_id' => $id, 'format' => $pdf ? 'pdf' : 'html',
            'content_sha256' => $certificate['content_sha256'], 'file_sha256' => hash('sha256', $bytes),
        ]);

        return response($bytes, 200, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $pdf ? 'application/pdf' : 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$file.'"',
        ]);
    }

    /** @return array{content_sha256: string, matches: bool|null} */
    public function verify(User $actor, int $id, int $item, CertificateVerificationData $data): array
    {
        $certificate = $this->certificate($actor, $id, $item);
        // Una copia anterior sigue siendo una emisión válida aunque se actualice un nombre en la nómina.
        $matches = $data->file_sha256 === null ? null : DB::table('audit_events')
            ->where('object_type', 'training_assignment')->where('object_id', (string) $item)
            ->where('event', 'training.certificate')->where('result', 'ok')
            ->whereJsonContains('changes', [
                'company_id' => $certificate['company_id'], 'campaign_id' => $id,
                'format' => 'pdf', 'file_sha256' => strtolower($data->file_sha256),
            ])->exists();

        return ['content_sha256' => $certificate['content_sha256'], 'matches' => $matches];
    }

    /** @return array{company_id:int, participant:string, company:string, campaign:string, date:CarbonImmutable, reference:string, content_sha256:string} */
    private function certificate(User $actor, int $id, int $item): array
    {
        $campaign = TrainingPolicy::get($actor, $id);
        $entry = TrainingPolicy::individual($actor, $campaign, $item, operation: 'training.certificate');
        abort_unless($entry->passed_at !== null, 403);
        if ($campaign->attendance_required) {
            abort_unless($entry->proof_id !== null && $entry->attended_at !== null && $entry->attended_at <= $entry->passed_at, 403);
        }
        if ($campaign->minimum_score !== null) {
            // El logro conserva la revisión del material con la que se obtuvo.
            abort_unless($entry->attempts()->where('passed', true)
                ->whereBetween('score', [$campaign->minimum_score, 100])
                ->where('created_at', '<=', $entry->passed_at)
                ->whereIn('material_id', $campaign->versions()->select('id'))->exists(), 403);
        }

        $date = CarbonImmutable::parse($entry->passed_at);
        // Mantener orden, codificación y fecha ISO para poder cotejar ambos formatos.
        $content = [
            'version' => 1, 'reference' => "CAP-$id-$item",
            'participant' => DB::table('people')->where('id', $entry->person_id)->value('name'),
            'company' => DB::table('companies')->where('id', $campaign->company_id)->value('name'),
            'campaign' => $campaign->name, 'approved_on' => $date->toDateString(),
        ];

        return $content + [
            'company_id' => $campaign->company_id, 'date' => $date,
            'content_sha256' => hash('sha256', json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
        ];
    }
}
