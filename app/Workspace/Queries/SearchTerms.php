<?php

namespace App\Workspace\Queries;

use Illuminate\Support\Str;

/** Una consulta se compila una vez y se aplica sobre texto original para conservar tildes y offsets. */
final class SearchTerms
{
    private const CONNECTORS = ['de', 'del', 'el', 'la', 'los', 'las', 'un', 'una', 'ante', 'en', 'para', 'y', 'o', 'a', 'frente', 'contra'];

    private const RECOVERY = '(?:recuperaci[oó]n(?:\W+\w+){0,8}\W+desastres?|desastres?(?:\W+\w+){0,8}\W+recuperaci[oó]n|disaster\s+recovery|drp)';

    private const CONTINUITY = '(?:plan\s+de\s+continuidad|continuidad\s+(?:del?\s+)?(?:negocio|servicio|operativa)|business\s+continuity|bcp)';

    /** @var list<string> */
    public readonly array $words;

    /** @var list<string> */
    private array $required = [];

    private string $phrase;

    private string $mark;

    private ?string $related = null;

    private ?string $preferred = null;

    private ?string $code = null;

    public function __construct(string $query)
    {
        $plain = strtolower(Str::ascii($query));
        $tokens = preg_split('/[^a-z0-9]+/', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $this->words = array_values(array_unique(array_diff($tokens, self::CONNECTORS)));
        $this->phrase = self::pattern(implode('[\s-]+', array_map(self::accent(...), $tokens)));
        if (preg_match('/^doc[\s-]*0*(\d+)$/', trim($plain), $id)) {
            $this->code = $id[1];
        }

        $words = $this->words;
        $synonyms = [];
        foreach ([['drp'], ['bcp'], ['disaster', 'recovery'], ['business', 'continuity', 'plan'],
            ['business', 'continuity'], ['plan', 'continuidad', 'negocio'], ['plan', 'continuidad', 'operativa'],
            ['plan', 'continuidad'], ['continuidad', 'negocio'], ['continuidad', 'operativa']] as $group) {
            if (! array_diff($group, $words)) {
                $synonyms = $group;
                break;
            }
        }
        $disaster = array_filter($words, fn (string $w) => str_starts_with('desastres', $w) && strlen($w) >= 5);
        if ($disaster && in_array('recuperacion', $words, true)) {
            $synonyms = ['recuperacion', ...$disaster];
        }
        if ($synonyms) {
            $words = array_diff($words, $synonyms);
            $recovery = in_array($synonyms[0], ['drp', 'disaster', 'recuperacion'], true);
            $this->preferred = self::pattern($recovery ? self::RECOVERY : self::CONTINUITY, true);
            $this->related = self::pattern($recovery ? self::CONTINUITY : self::RECOVERY, true);
        }
        $parts = [];
        foreach ($words as $word) {
            $part = self::accent($word);
            $this->required[] = self::pattern($part);
            $parts[] = $part;
        }
        if ($synonyms) {
            $parts[] = '(?:'.self::RECOVERY.'|'.self::CONTINUITY.')(?![\pL\pN])';
        }
        $this->mark = self::pattern('('.implode('|', $parts).')');
    }

    private static function accent(string $word): string
    {
        return strtr($word, ['a' => '[aá]', 'e' => '[eé]', 'i' => '[ií]', 'o' => '[oó]', 'u' => '[uúü]', 'n' => '[nñ]']);
    }

    private static function pattern(string $body, bool $whole = false): string
    {
        return '~(?<![\pL\pN])(?:'.$body.')'.($whole ? '(?![\pL\pN])' : '').'~iu';
    }

    /**
     * @return array{rank: float, exact_code: bool, snippet: list<array{text:string,match:bool}>}|null
     */
    public function document(string $title, string $body, int $id): ?array
    {
        if ($this->code !== null) {
            return $this->code === (string) $id ? ['rank' => 1.0, 'exact_code' => true, 'snippet' => []] : null;
        }
        if (! $this->words) {
            return null;
        }
        $allInTitle = true;
        foreach ($this->required as $pattern) {
            if (! preg_match($pattern, $title)) {
                if (! preg_match($pattern, $body)) {
                    return null;
                }
                $allInTitle = false;
            }
        }
        $rank = $allInTitle ? 0.82 : 0.52;
        $passage = $allInTitle ? $title : $body;
        if ($this->related && $this->preferred) {
            if (preg_match($this->preferred, $title)) {
                $rank = 0.93;
                $passage = $title;
            } elseif (preg_match($this->preferred, $body)) {
                $rank = 0.91;
                $passage = $body;
            } elseif (preg_match($this->related, $title)) {
                $rank = 0.88;
                $passage = $title;
            } elseif (preg_match($this->related, $body)) {
                $rank = 0.56;
                $passage = $body;
            } else {
                return null;
            }
            // Ante dos coincidencias del mismo nivel se prefiere el contexto más completo.
            if ($rank >= 0.91 && (preg_match($this->related, $title) || preg_match($this->related, $body))) {
                $rank += 0.01;
            }
        }
        if (preg_match($this->phrase, $title)) {
            $rank = 1.0;
            $passage = $title;
        } elseif (preg_match($this->phrase, $body)) {
            $rank = max($rank, 0.95);
            $passage = $body;
        }

        return ['rank' => $rank, 'exact_code' => false, 'snippet' => $this->snippet($passage)];
    }

    /** @return list<array{text:string, match:bool}> */
    private function snippet(string $text): array
    {
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
        preg_match_all($this->mark, $text, $matches, PREG_OFFSET_CAPTURE);
        $hits = $matches[0];
        $origin = $hits[0][1] ?? 0;
        // Preferir una ventana con varios términos próximos a una mención aislada.
        $best = 0;
        $left = 0;
        foreach ($hits as $right => [, $end]) {
            while ($end - $hits[$left][1] > 114) {
                $left++;
            }
            if ($right - $left > $best) {
                $origin = $hits[$left][1];
                $best = $right - $left;
            }
        }
        $start = max(0, mb_strlen(substr($text, 0, $origin)) - 44);
        $excerpt = ($start ? '…' : '').mb_substr($text, $start, 188).(mb_strlen($text) > $start + 188 ? '…' : '');
        $parts = preg_split($this->mark, $excerpt, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $segments = [];
        foreach ($parts as $i => $part) {
            if ($part !== '') {
                $segments[] = ['text' => $part, 'match' => $i % 2 === 1];
            }
        }

        return $segments;
    }
}
