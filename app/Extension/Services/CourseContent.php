<?php

namespace App\Extension\Services;

use App\Extension\Data\CampaignData;
use App\Extension\Data\MaterialData;
use App\Extension\Data\QuizAnswersData;
use App\Extension\Models\ExtensionProof;
use App\Extension\Models\TrainingCampaign;
use App\Extension\Models\TrainingMaterial;
use App\Models\User;

final class CourseContent
{
    /** @return array<string,mixed> */
    public static function prepare(User $actor, TrainingCampaign $campaign, CampaignData|MaterialData $data): array
    {
        $previous = $data instanceof MaterialData ? $campaign->currentMaterial()->details : [];
        $presentation = $previous['presentation_id'] ?? null;
        if ($data instanceof MaterialData && $data->remove_presentation) {
            Revision::require(! $data->presentation, 'presentation', 'Elige entre quitar la presentación o reemplazarla.');
            $presentation = null;
        }
        if ($data->presentation) {
            Revision::require($data->presentation->openFile()->fread(5) === '%PDF-', 'presentation', 'Adjunta una presentación en PDF.');
        }
        if ($data->video_url) {
            $url = parse_url($data->video_url);
            Revision::require(! empty($url['host']) && ! isset($url['user']) && ! str_contains($data->video_url, '\\'), 'video_url', 'Usa un enlace HTTPS sin credenciales.');
        }
        $quiz = $data->quiz ?: ($previous['quiz'] ?? []);
        Revision::require(! $quiz || $campaign->minimum_score > 0, 'minimum_score', 'Para usar el cuestionario elige un mínimo entre 1 y 100.');
        foreach ($quiz as $i => $question) {
            $options = array_map(fn ($text) => mb_strtolower(trim($text)), $question['options']);
            Revision::require(count(array_unique($options)) === count($options) && isset($options[(int) $question['correct']]), 'quiz', 'Revisa las opciones y la respuesta correcta de la pregunta '.($i + 1).'.');
        }

        return [
            'material' => $data->material, 'video_url' => $data->video_url,
            'presentation_id' => $data->presentation ? ExtensionProof::store($actor, $data->presentation) : $presentation,
            'quiz' => $quiz,
        ];
    }

    /** @return array{int,int} */
    public static function grade(User $actor, TrainingMaterial $material, QuizAnswersData $data): array
    {
        $quiz = $material->details['quiz'] ?? [];
        Revision::require($quiz && count($quiz) === count($data->answers), 'answers', 'Responde todas las preguntas de la versión vigente.');
        $hits = 0;
        $lines = ['Cuestionario · Material v'.$material->version];
        foreach ($quiz as $i => $question) {
            $selected = (int) $data->answers[$i];
            Revision::require(isset($question['options'][$selected]), 'answers', 'Selecciona una opción válida en cada pregunta.');
            $hits += (int) ($selected === (int) $question['correct']);
            $lines[] = ($i + 1).'. '.$question['prompt']."\nRespuesta elegida · ".$question['options'][$selected];
        }
        $score = intdiv(100 * $hits, count($quiz));
        $lines[] = "Resultado · $score/100";

        return [$score, ExtensionProof::text($actor, implode("\n\n", $lines))];
    }
}
