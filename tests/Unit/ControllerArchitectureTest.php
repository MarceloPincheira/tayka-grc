<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Symfony\Component\Finder\Finder;

it('mantiene las consultas y transacciones fuera de los controladores y middleware HTTP', function () {
    $httpFiles = Finder::create()
        ->files()
        ->in(dirname(__DIR__, 2).'/app')
        ->path('#(^|/)Http/(Controllers|Middleware)/#')
        ->name('*.php')
        ->sortByName();
    $parser = (new ParserFactory)->createForHostVersion();
    $resolver = new NodeTraverser(new NameResolver);
    $finder = new NodeFinder;
    $directCalls = [];
    $persistenceMethods = [
        'fresh', 'refresh', 'newQuery', 'getConnection', 'lockForUpdate', 'sharedLock',
        'whereKey', 'whereHas', 'whereColumn', 'joinSub', 'leftJoin', 'selectRaw',
        'firstOrCreate', 'updateOrCreate', 'insertGetId', 'insertOrIgnore',
    ];

    expect($httpFiles->count())->toBeGreaterThan(0);
    foreach ($httpFiles as $file) {
        $nodes = $resolver->traverse($parser->parse($file->getContents()) ?? []);
        foreach ($finder->findInstanceOf($nodes, StaticCall::class) as $call) {
            if (! $call->class instanceof Name) {
                continue;
            }

            $class = $call->class->toString();
            if ($class === DB::class || is_subclass_of($class, Model::class)) {
                $directCalls[] = $file->getRelativePathname().':'.$call->getStartLine().' '.$class;
            }
        }

        foreach ($finder->findInstanceOf($nodes, MethodCall::class) as $call) {
            if ($call->name instanceof Identifier && in_array($call->name->name, $persistenceMethods, true)) {
                $directCalls[] = $file->getRelativePathname().':'.$call->getStartLine().' ->'.$call->name;
            }
        }
    }

    expect($directCalls)->toBe([]);
});
