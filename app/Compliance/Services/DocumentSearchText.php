<?php

namespace App\Compliance\Services;

use App\Compliance\Models\DocumentTranscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\LazyCollection;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Node\RawMarkupContainerInterface;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Parser\MarkdownParser;
use Throwable;

final class DocumentSearchText
{
    private const CONVERTIBLE = [ExtractDocumentText::DOCX, ExtractDocumentText::PDF];

    public function __construct(private ExtractDocumentText $converter) {}

    /**
     * El llamante limita las versiones a los originales que la persona puede leer.
     * La caché solo guarda texto del original, sin permisos ni respuestas de búsqueda.
     *
     * @param  iterable<object>  $versions
     * @return iterable<int,string>
     */
    public function texts(iterable $versions): iterable
    {
        $rows = LazyCollection::make(function () use ($versions) {
            foreach ($versions as $v) {
                if ($v->confirmed_at && ! $v->damaged_at && ! $v->request_id) {
                    yield $v;
                }
            }
        });
        foreach ($rows->chunk(32) as $batch) {
            $files = $batch->collect();
            $keys = $files->mapWithKeys(fn ($v) => [$v->id => "document-text:v1:$v->id:$v->sha256"]);
            try {
                $cache = Cache::many($keys->values()->all());
            } catch (Throwable) {
                $cache = [];
            }
            $transcripts = DocumentTranscription::query()
                ->join('document_versions as v', 'v.id', 'version_id')
                ->whereIn('version_id', $files->whereIn('mime', self::CONVERTIBLE)->pluck('id'))
                ->whereColumn('source_sha256', 'v.sha256')
                ->selectRaw('distinct on (version_id) version_id, source_sha256, markdown')
                ->orderBy('version_id')->orderByDesc('revision')->get()->keyBy('version_id');

            foreach ($files as $v) {
                $key = $keys->get($v->id);
                try {
                    $text = $this->original($v, $key, $cache[$key] ?? null);
                } catch (Throwable) {
                    // Un archivo inaccesible o alterado no da acceso a su transcripción.
                    yield $v->id => '';

                    continue;
                }
                $transcript = $transcripts->get($v->id);
                if ($transcript && $transcript->source_sha256 === $v->sha256) {
                    try {
                        $text = trim($text."\n".$this->plain($transcript->markdown));
                    } catch (Throwable) {
                        // Si falla el descifrado de la corrección, queda el original verificado.
                    }
                }
                yield $v->id => $text;
            }
        }
    }

    private function original(object $v, string $key, mixed $cached): string
    {
        if ($v->mime !== VersionVault::MARKDOWN && ! in_array($v->mime, self::CONVERTIBLE, true)) {
            return '';
        }

        if (is_string($cached)) {
            try {
                $payload = Crypt::decryptString($cached);
                if (str_starts_with($payload, $key."\n")) {
                    return substr($payload, strlen($key) + 1);
                }
            } catch (Throwable) {
                // Tras una rotación de claves se vuelve a comprobar el original.
            }
        }

        $bytes = VersionVault::verifiedBytes($v, false);
        if ($v->mime === VersionVault::MARKDOWN) {
            $text = $this->plain($bytes);
        } else {
            try {
                $text = $this->plain($this->converter->extract($v->mime, $bytes)[0]);
            } catch (Throwable) {
                // Un PDF sin capa de texto todavía puede tener transcripción.
                $text = '';
            }
        }

        try {
            Cache::put($key, Crypt::encryptString($key."\n".$text), $text === '' ? 300 : 86400);
        } catch (Throwable) {
            // La caché es opcional.
        }

        return $text;
    }

    private function plain(string $markdown): string
    {
        VersionVault::validateMarkdown($markdown);
        $environment = new Environment([
            'max_nesting_level' => 20, 'max_delimiters_per_line' => 1000,
            'table' => ['max_autocompleted_cells' => 1000],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);
        $document = (new MarkdownParser($environment))->parse($markdown);
        $parts = [];
        foreach ($document->iterator() as $node) {
            if ($node instanceof StringContainerInterface && ! $node instanceof RawMarkupContainerInterface) {
                $parts[] = $node->getLiteral();
            }
        }

        return trim((string) preg_replace('/\s+/u', ' ', implode(' ', $parts)));
    }
}
