## Context

El cuerpo de diálogo es un contenedor desplazable independiente. Un control nativo o una columna implícita pueden superar su ancho útil y el rebote táctil deja ver espacio vacío. Las tablas requieren su propio desplazamiento.

## Goals / Non-Goals

Conservar zoom, navegación, controles nativos de fecha y archivo, foco y temas. Se excluyen cambios de negocio y una declaración de conformidad global.

## Decisions

- Aplicar el [reajuste de contenido de W3C](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html) y las pautas de [disposición de Apple](https://developer.apple.com/design/human-interface-guidelines/layout) a anchos reales del panel. Permitir reducir pistas y campos antes de limitar rebote horizontal.
- Usar la referencia web de [Google](https://web.dev/articles/accessible-tap-targets) para objetivos táctiles y mantener la respuesta de pulsación de los [botones de Apple](https://developer.apple.com/design/human-interface-guidelines/buttons). Las unidades de las plataformas son distintas.
- Integrar el borrado de [Apple](https://developer.apple.com/design/human-interface-guidelines/text-fields) y [Carbon de IBM](https://carbondesignsystem.com/components/search/usage/) con nombres accesibles y foco devuelto al control.
- Mantener el contexto de progreso de [Microsoft Fluent](https://fluent2.microsoft.design/components/web/react/core/spinner/usage/) sin desplazar el texto de la acción.

## Risks / Trade-offs

Comprobar ancho real de contenido y controles, además del desplazamiento. Los navegadores de prueba no reproducen todo el comportamiento elástico de Safari en una pantalla física. No cancelar gestos globalmente.
