<?php

it('conserva un criterio y una prueba enlazados por cada función original sin duplicar números', function () {
    $root = dirname(__DIR__, 2);
    $audit = $root.'/docs/auditoria';
    $scope = file_get_contents($root.'/GRC-alcance-funcional.md');
    $index = file_get_contents($audit.'/README.md');
    preg_match_all('/^### (\d{2}\. .+)$/m', $scope, $headings);
    preg_match_all('/^\| (\d{2}\. [^|]+) \| [^|]+ \| \[[^\]]+\]\(([^)]+)\) \| \[(?:Pest|Playwright)\]\((\.\.\/\.\.\/tests\/[^)]+)\) \|$/m', $index, $entries);
    expect($headings[1])->toHaveCount(28)->and($entries[1])->toBe($headings[1]);
    foreach ($entries[1] as $i => $name) {
        $guide = file_get_contents($audit.'/'.$entries[2][$i]);
        expect($guide)->toMatch('/^(?:##|\|) '.substr($name, 0, 2).'\. /m')
            ->and(is_file($audit.'/'.$entries[3][$i]))->toBeTrue();
    }
});

it('mantiene accesibles los archivos locales citados en la auditoría', function () {
    $audit = dirname(__DIR__, 2).'/docs/auditoria';
    $missing = [];
    foreach (glob($audit.'/*.md') as $path) {
        preg_match_all('~(?:\]\(|^\[[^\]]+\]:\s+)([^)\s#]+)~m', file_get_contents($path), $matches);
        foreach ($matches[1] as $link) {
            if (! str_starts_with($link, 'https://') && ! str_starts_with($link, 'http://') && ! is_file($audit.'/'.$link)) {
                $missing[] = basename($path).' → '.$link;
            }
        }
    }
    expect($missing)->toBe([]);
});
