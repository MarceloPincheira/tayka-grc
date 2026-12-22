# Tasks

## 1. Comportamiento

- [x] 1.1 Verificar en rojo las regresiones de persona, regreso y solicitud.
- [x] 1.2 Comprobar historial individual y protección ante fichas obsoletas.
- [x] 1.3 Comprobar regreso paginado, destino de la solicitud y denegaciones.
- [x] 1.4 Reproducir y corregir la sustitución involuntaria de ficha al filtrar el directorio.

## 2. Revisión

- [x] 2.1 Ejecutar comprobaciones focalizadas y validar OpenSpec en modo estricto.
- [x] 2.2 Verificar los recorridos con Playwright.

## Evidencia

- En rojo, Vitest reprodujo tres fallos de resolución ambigua, filtrado individual y navegación. Pest reprodujo cuatro redirecciones incompletas, una por cada módulo y otra al abrir una solicitud.
- En verde, las pruebas de organización, nómina y extensiones sumaron 15 éxitos en Vitest. ExtensionTest pasó 29 pruebas con 548 aserciones en PostgreSQL efímero y almacenamiento separado. Incluye la denegación de consultas restringidas y el descarte de páginas ilegítimas y orígenes externos.
- Pint aprobó los siete archivos PHP y Larastan focalizado los seis archivos de aplicación. Playwright detectó ocho recorridos de escritorio y móvil en los dos archivos afectados. La comprobación visual se registra por separado.
- El ciclo adicional del filtro reprodujo la selección automática incorrecta de la segunda persona al excluir a la primera. Al exigir una selección explícita en ese caso, pasaron las 11 pruebas de navegación y nómina. El recorrido de navegador adicional se encuentra en `ciclo-directorio.spec.ts`.

La [verificación integrada](../revision-navegacion-global/verificacion.md) incluye los recorridos de navegador de este cambio.
