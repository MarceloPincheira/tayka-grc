## Context

El análisis de las superficies de diseño y producción detectó bandas de riesgo similares al eliminar el color, poco contraste del borde de campos claros y discrepancias de nombres accesibles. Se consultaron las guías de Google web.dev sobre uso del color, foco, movimiento y evaluación manual y WCAG 2.2.

## Goals / Non-Goals

Mejorar el comportamiento predeterminado y permitir ajustes independientes desde la guía, el acceso y la apariencia del producto. Se mantiene la política del tema de cuenta. El alcance es la web, sin certificar cumplimiento integral ni modificar archivos exportados.

## Decisions

- Dar primero al sistema de diseño indicadores visibles de banda y estado, límites de campo contrastados, foco distinguible y nombres accesibles. Reutilizar estos patrones en la aplicación.
- Integrar preferencias de contraste, escala de texto y movimiento en Vue y Tailwind mediante atributos raíz, con controles nativos y recordatorio local por navegador sin datos personales. Permitir volver a las opciones iniciales.
- Mantener las señales de color existentes con redundancia de forma o texto. Respetar colores forzados y preferencias del dispositivo y medir el efecto con teclado, temas claro y oscuro, simulación cromática y axe.

## Risks / Trade-offs

- La ampliación puede desbordar barras y diálogos. Verificar anchos pequeños y navegación con teclado.
- La simulación es una aproximación. Documentar límites y las revisiones con usuarios que queden pendientes.
