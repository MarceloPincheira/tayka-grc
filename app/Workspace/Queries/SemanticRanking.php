<?php

namespace App\Workspace\Queries;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Una instancia por búsqueda. Solo salen del proceso los textos ya autorizados,
 * hacia un servicio interno fijo que devuelve una puntuación por posición.
 */
final class SemanticRanking
{
    private const MIN_SCORE = 0.60;

    /** @var list<string> */
    private array $keys = [];

    /** @var list<string> */
    private array $texts = [];

    /** @var array<string, array{rank: float, passage: string}> */
    private array $best = [];

    private bool $failed = false;

    private float $deadline;

    private function __construct(private string $query, private bool $warming = false)
    {
        $this->deadline = microtime(true) + 1.5;
    }

    public static function forQuery(string $query): ?self
    {
        if (! config('semantic.enabled') || ! preg_match('/\p{L}{3,}.*\s+.*\p{L}{3,}/us', trim($query))) {
            return null;
        }

        return new self($query);
    }

    public static function warmup(): self
    {
        return new self('Preparación local', true);
    }

    public function add(string $key, string $title, string $body = ''): void
    {
        $this->queue($key, mb_substr(trim($title), 0, 260));
        if ($body === '' || $this->failed) {
            return;
        }

        // Ventanas cortas con contexto en los límites. El pasaje se conserva literalmente.
        $previous = '';
        preg_match_all('/.{1,184}(?:\s+|$)|.{184}/us', $body, $parts);
        foreach ($parts[0] as $part) {
            $this->queue($key, trim($previous.$part));
            if ($this->failed) {
                break;
            }
            $previous = mb_substr($part, -48);
        }
    }

    private function queue(string $key, string $text): void
    {
        if ($this->failed || $text === '') {
            return;
        }
        $this->texts[] = $text;
        $this->keys[] = $key;
        if (count($this->texts) === 256) {
            $this->flush();
        }
    }

    /** @return array<string, array{rank: float, passage: string}> */
    public function results(): array
    {
        $this->flush();

        return $this->failed ? [] : $this->best;
    }

    public function available(): bool
    {
        return ! $this->failed;
    }

    private function flush(): void
    {
        if ($this->failed || ! $this->texts) {
            return;
        }

        $timeout = $this->warming ? 24.0 : $this->deadline - microtime(true);
        if ($timeout < 0.05) {
            $this->failed = true;

            return;
        }

        try {
            $response = Http::withoutRedirecting()->withOptions(['proxy' => ''])
                ->connectTimeout(min(0.25, $timeout))->timeout($timeout)
                ->post('http://semantic:8081/score', ['query' => $this->query, 'texts' => $this->texts]);
            $scores = $response->ok() ? $response->json('scores') : null;
        } catch (ConnectionException) {
            $scores = null;
        }

        if (! is_array($scores) || ! array_is_list($scores) || count($scores) !== count($this->texts)) {
            $this->failed = true;

            return;
        }
        foreach ($scores as $i => $score) {
            if ((! is_float($score) && ! is_int($score)) || ! is_finite($score) || abs($score) > 1) {
                $this->failed = true;

                return;
            }
            $key = $this->keys[$i];
            if (! $this->warming && $score >= self::MIN_SCORE && $score > ($this->best[$key]['rank'] ?? 0)) {
                $this->best[$key] = ['rank' => (float) $score, 'passage' => $this->texts[$i]];
            }
        }
        $this->texts = [];
        $this->keys = [];
    }
}
