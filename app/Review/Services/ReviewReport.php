<?php

namespace App\Review\Services;

use App\Compliance\Services\DocumentExport;
use App\Models\User;
use App\Review\Models\ReviewCut;
use App\Review\Queries\HistoricalReview;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class ReviewReport
{
    /** @param list<int> $conclusions */
    public static function issue(User $actor, object $audit, int $id, string $template, string $format, array $conclusions): int
    {
        $cut = ReviewCut::query()->findOrFail($id);
        $view = HistoricalReview::read($actor, $audit, $cut, true);
        $title = match ($template) {
            'direccion-v1' => 'Revisión por la dirección','comite-v1' => 'Informe para el comité','auditoria-v1' => 'Informe de auditoría',default => abort(422)
        };
        $lines = ["# $title", "Plantilla $template · Corte $id · $cut->date", "{$view['audit']} · {$view['company_name']} · {$view['country']} · ".($view['framework'] ?? 'Todos los marcos'), $view['rule']];
        $sections = [];
        foreach ($view['metrics'] as $m) {
            $sections['Indicadores'][] = $m['label'].' · '.($m['value'] ?? 'Sin datos').' '.$m['unit'].' · '.$m['formula'];
        }
        foreach ($view['controls'] as $c) {
            $sections['Controles y fuentes'][] = "{$c['framework']} {$c['edition']} · {$c['code']} · {$c['service']} · {$c['name']} · {$c['coverage']} % · {$c['implemented_count']}/{$c['company_count']} · {$c['owner']}";
            foreach ($c['files'] as $v) {
                $sections['Controles y fuentes'][] = "Respaldo {$v['id']} · {$v['title']} v{$v['number']} · {$v['sha256']}";
            }
            foreach ($c['gaps'] as $gap) {
                $sections['Brechas'][] = $c['code'].' · '.$gap;
            }
        }
        foreach ($view['risks'] as $r) {
            $sections['Riesgos'][] = "{$r['name']} · {$r['method']} · escala {$r['scale']} · puntaje {$r['score']}";
        }
        foreach ($view['actions'] as $a) {
            $sections['Acciones'][] = "{$a['name']} · {$a['progress']} % · {$a['due_on']}";
        }
        if ($conclusions) {
            $accepted = collect(ReviewAssistant::visible($actor, 'corte', $id))->whereStrict('accepted', true)->keyBy('id');
            foreach ($conclusions as $reference) {
                $conclusion = $accepted->get($reference);
                abort_unless($conclusion !== null && ! $conclusion['unsupported'], 403);
                $sections['Conclusiones revisadas'][] = $conclusion['decision'];
                foreach ($conclusion['sources'] as $source) {
                    $sections['Conclusiones revisadas'][] = "Corte $id · ".$source['fragment'];
                }
            }
        }
        $order = match ($template) {
            'auditoria-v1' => ['Controles y fuentes', 'Brechas', 'Acciones', 'Riesgos', 'Indicadores'],
            'comite-v1' => ['Acciones', 'Riesgos', 'Brechas', 'Indicadores', 'Controles y fuentes'],
            default => ['Indicadores', 'Riesgos', 'Controles y fuentes', 'Brechas', 'Acciones']
        };
        if ($conclusions) {
            $order[] = 'Conclusiones revisadas';
        }
        foreach ($order as $key) {
            $lines[] = "## $key";
            array_push($lines, ...($sections[$key] ?? ['Sin registros']));
        }
        $doc = (object) ['kind' => 'annex', 'title' => $title, 'current' => false, 'status' => 'draft', 'number' => 1, 'document_id' => $id, 'valid_from' => $cut->date, 'valid_until' => $cut->date];
        $bytes = DocumentExport::render($doc, implode("\n\n", $lines), $format);
        HistoricalReview::read($actor->refresh(), $audit, $cut, true);

        return DB::table('review_reports')->insertGetId(['cut_id' => $id, 'format' => $format, 'template' => $template, 'sha256' => hash('sha256', $bytes), 'content' => encrypt($bytes), 'author_id' => $actor->id, 'created_at' => now()]);
    }

    /** @return array{string,string} */
    public static function download(User $actor, object $audit, int $id): array
    {
        $report = DB::table('review_reports')->find($id);
        abort_unless(is_object($report), 403);
        HistoricalReview::read($actor, $audit, ReviewCut::query()->findOrFail($report->cut_id), true);
        $bytes = decrypt($report->content);
        abort_unless(hash_equals($report->sha256, hash('sha256', $bytes)), 409);
        Audit::record('informes.download', 'review_report', $id);

        return [$bytes, "informe-$id.$report->format"];
    }
}
