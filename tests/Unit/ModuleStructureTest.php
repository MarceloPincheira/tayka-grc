<?php

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;

it('carga cada clase del módulo desde su carpeta de responsabilidad', function (string $module) {
    $app = dirname(__DIR__, 2).'/app/';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($app.$module, FilesystemIterator::SKIP_DOTS));
    $misplaced = [];
    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $path = substr($file->getPathname(), strlen($app), -4);
        $class = 'App\\'.str_replace('/', '\\', $path);
        $reflection = new ReflectionClass($class);
        expect($reflection->getFileName())->toBe($file->getPathname());

        $name = $reflection->getShortName();
        $directory = preg_replace('~^[^/]+/(OAuth/)?~', '', dirname($path).'/');
        $expected = match (true) {
            $reflection->isSubclassOf(Model::class) => 'Models/',
            $reflection->isSubclassOf(Data::class) => 'Data/',
            $reflection->isSubclassOf(Command::class) => 'Console/Commands/',
            str_ends_with($name, 'Controller') => 'Http/Controllers/',
            str_ends_with($name, 'Query') => 'Queries/',
            str_ends_with($name, 'Policy') => 'Policies/',
            default => null,
        };
        if ($directory === '' || ($expected !== null && $directory !== $expected)) {
            $misplaced[] = $path;
        }
    }
    expect($misplaced)->toBeEmpty();
})->with(['Assistance', 'Compliance', 'Diligence', 'Exchange', 'Extension', 'Identity', 'Mcp', 'Review', 'Risk', 'Workspace']);
