<!doctype html>
<html lang="es" @if ($page['component'] !== 'DesignSystem') data-theme="{{ $page['props']['auth']['theme'] ?? 'system' }}" @endif>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="/tayka.svg" type="image/svg+xml">
<script>
    // Resolver Sistema antes de cargar los estilos evita el destello de la paleta clara.
    if (document.documentElement.dataset.theme === 'system') {
        document.documentElement.dataset.theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
    }
</script>
@vite('resources/js/app.ts')
@inertiaHead
</head>
<body>@inertia</body>
</html>
