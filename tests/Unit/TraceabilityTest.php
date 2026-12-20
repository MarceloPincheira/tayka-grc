<?php

use PHPUnit\Framework\Assert;

it('enlaza las 28 funciones con requisitos, tareas existentes y pruebas de aceptación', function () {
    $root = dirname(__DIR__, 2).'/openspec/changes/desarrollo-completo-tayka-grc';
    $matrix = (string) file_get_contents($root.'/trazabilidad.md');
    $tasks = (string) file_get_contents($root.'/tasks.md');
    preg_match_all('/^\[([a-z-]+)\]: (\S+)$/m', $matrix, $refs, PREG_SET_ORDER);
    $paths = [];
    foreach ($refs as [, $key, $path]) {
        Assert::assertFileExists($root.'/'.$path);
        $paths[$key] = $path;
    }
    preg_match_all('/^\| (\d\d)\. [^|]+\| ([^|]+)\| ([^|]+)\| ([^|]+)\|$/m', $matrix, $items, PREG_SET_ORDER);
    Assert::assertSame(range(1, 28), array_map('intval', array_column($items, 1)));
    foreach ($items as [, $id, $spec, $numbers, $tests]) {
        foreach ([$spec => 'specs/', $tests => '../../../tests/'] as $cell => $prefix) {
            preg_match_all('/\]\[([a-z-]+)\]/', $cell, $links);
            Assert::assertNotEmpty($links[1], $id);
            foreach ($links[1] as $key) {
                Assert::assertStringStartsWith($prefix, $paths[$key] ?? '', $id);
            }
        }
        preg_match_all('/\d+\.\d+/', $numbers, $matches);
        Assert::assertNotEmpty($matches[0], $id);
        foreach ($matches[0] as $number) {
            Assert::assertMatchesRegularExpression('/^- \[[ x]\] '.preg_quote($number, '/').' /m', $tasks, $id);
        }
    }
});
