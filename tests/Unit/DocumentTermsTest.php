<?php

use App\Workspace\Queries\SearchTerms;

it('destaca el mejor pasaje entre palabras distantes y conserva el texto como datos', function () {
    $terms = new SearchTerms('pérdida conexión');
    $found = $terms->document('Verificaciones', 'Conexión '.str_repeat('lejano ', 45).'PÉRDIDA de conexión <img> y retorno.', 20);
    expect($found)->not->toBeNull();
    $parts = collect($found['snippet']);
    expect($parts->where('match', true)->pluck('text')->all())->toBe(['PÉRDIDA', 'conexión'])
        ->and($parts->implode('text', ''))->toContain('<img>');
});

it('separa términos comunes de la expansión de continuidad y evita coincidencias parciales de siglas', function () {
    $terms = new SearchTerms('DRP laboratorio');
    expect($terms->document('Medidas de laboratorio', 'Plan de continuidad', 4))->not->toBeNull()
        ->and($terms->document('Medidas de laboratorio', 'DRPxyz', 5))->toBeNull()
        ->and($terms->document('Oficina', 'DRP', 6))->toBeNull()
        ->and((new SearchTerms('***'))->document('Procedimientos', 'Texto de ejemplo', 1))->toBeNull();
});

it('acepta palabras invertidas de recuperación y equivalencias del nombre completo del plan', function () {
    $terms = new SearchTerms('recuperación ante desastres');
    expect($terms->document('Simulacro', 'Tras un desastre se evalúa la recuperación.', 12))->not->toBeNull()
        ->and((new SearchTerms('plan de continuidad del negocio'))->document('Medidas', 'BCP local', 3))->not->toBeNull();
});

it('distingue un plan con recuperación de una mención aislada sin desplazar una sigla literal', function () {
    $terms = new SearchTerms('BCP');
    $single = $terms->document('Referencia', 'Datos sobre continuidad operativa.', 1);
    $both = $terms->document('Protocolo', 'Continuidad operativa y medidas del DRP.', 2);
    $literal = $terms->document('Siglas', 'Objetivo BCP.', 3);
    expect($both['rank'])->toBeGreaterThan($single['rank'])->toBeLessThan($literal['rank']);
});
