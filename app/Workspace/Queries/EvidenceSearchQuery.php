<?php

namespace App\Workspace\Queries;

use App\Compliance\Queries\EvidenceTextQuery;
use App\Models\User;
use Symfony\Component\Mime\MimeTypes;

/**
 * @phpstan-type Citation array{name:string, url:string, revision:int, page:int, unit:string, method:string, control:?string, period:string, status:string, company_id:int}
 * @phpstan-type EvidenceHit array{name:string, url:string, revision:int, page:int, unit:string, method:string, control:?string, period:string, status:string, company_id:int, rank:float, exact_code:bool, semantic?:bool, snippet:list<array{text:string,match:bool}>}
 */
class EvidenceSearchQuery
{
    public function __construct(private EvidenceTextQuery $files) {}

    /**
     * @param  ?bool  $semanticMode  null permite degradar a texto en la búsqueda global. Las comparaciones fijan su modo.
     * @return array<int, EvidenceHit>
     */
    public function matches(User $actor, string $query, ?int $company = null, ?bool $semanticMode = null): array
    {
        $terms = new SearchTerms($query);
        $ranking = $semanticMode === false ? null : SemanticRanking::forQuery($query);
        abort_if($semanticMode && ! $ranking, 503);
        $candidates = $best = [];
        foreach ($this->files->searchPages($actor, $company) as [$file, $pages]) {
            if ($ranking) {
                $candidates[$file->id] = $file;
            }
            foreach ($pages as $unit) {
                $number = $unit['page'];
                $id = $file->id;
                $match = $terms->document('', $unit['text'], $file->document_id);
                if ($match) {
                    if (! isset($best[$id]) || $match['rank'] > $best[$id]['rank']) {
                        $best[$id] = $match + self::citation($file, $number, $unit['method']);
                    }
                } elseif (! isset($best[$id])) {
                    $ranking?->add("$id:$number:".$unit['method'], '', $unit['text']);
                }
            }
        }
        if ($ranking) {
            $scores = $ranking->results();
            abort_if($semanticMode && ! $ranking->available(), 503);
            foreach ($scores as $key => $hit) {
                [$id, $number, $method] = explode(':', $key, 3);
                $id = (int) $id;
                if (isset($best[$id]) && (! isset($best[$id]['semantic']) || $best[$id]['rank'] >= $hit['rank'])) {
                    continue;
                }
                $best[$id] = [
                    'rank' => $hit['rank'], 'exact_code' => false, 'semantic' => true,
                    'snippet' => [['text' => $hit['passage'], 'match' => false]],
                ] + self::citation($candidates[$id], (int) $number, $method);
            }
        }

        return $best ? $this->revalidate($actor, $best) : [];
    }

    /**
     * Revalidar después de la inferencia. Descartar también el pasaje si cambió la revisión.
     *
     * @param  array<int,EvidenceHit>  $matches
     * @return array<int,EvidenceHit>
     */
    public function revalidate(User $actor, array $matches): array
    {
        // Una revocación en otra sesión no invalida la relación de roles ya cargada.
        $visible = $this->files->references($actor->refresh(), array_keys($matches));
        foreach ($matches as $id => $hit) {
            $file = $visible->get($id);
            if (! $file || $file->revision !== $hit['revision']) {
                unset($matches[$id]);

                continue;
            }
            $matches[$id] = self::citation($file, $hit['page'], $hit['method']) + $hit;
        }

        return $matches;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int,array{name:string,url:string,company_id:int}>
     */
    public function references(User $actor, array $ids): array
    {
        $references = [];
        foreach ($this->files->references($actor->refresh(), $ids) as $file) {
            $references[$file->id] = [
                'name' => self::name($file), 'url' => self::url($file), 'company_id' => $file->company_id,
            ];
        }

        return $references;
    }

    public static function name(object $file): string
    {
        $ext = MimeTypes::getDefault()->getExtensions($file->mime)[0] ?? 'bin';

        return "$file->title · documento-$file->document_id-v$file->number.$ext";
    }

    public static function url(object $file): string
    {
        return "/evidencias/versiones/$file->id/lectura-archivo";
    }

    /** @return Citation */
    public static function citation(object $file, int $number, string $method): array
    {
        return [
            'name' => self::name($file), 'url' => self::url($file)."?pagina=$number",
            'company_id' => $file->company_id, 'revision' => $file->revision,
            'unit' => match ($file->mime) {
                'application/pdf' => 'Página',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'Hoja',
                default => 'Unidad',
            },
            'page' => $number, 'method' => $method, 'control' => $file->control_code,
            'period' => $file->period_from.' – '.$file->period_until,
            'status' => match ($file->status) {
                'review' => 'En revisión', 'approved' => 'Aprobada', 'observed' => 'Observada',
                'rejected' => 'Rechazada', default => 'Histórica',
            },
        ];
    }
}
