## Context

La guía de Tayka GRC comparte componentes con el producto. El lienzo de gráficos, las muestras y la descarga leen colores calculados y requieren actualización al alternar. La revisión prioriza el uso en escritorio.

## Goals / Non-Goals

Comparar la misma sección con distintos fondos conservando la interacción. Quedan pendientes de validación el despliegue general, la persistencia y la preferencia del sistema operativo.

## Decisions

- Usar un atributo temporal en la raíz mientras se muestra la guía oscura. Incluye los diálogos y superposiciones. Retirarlo al salir y restaurar la paleta de referencia.
- Representar la selección en la URL de la guía y conservar su fragmento, el historial y el estado de los ejemplos. Omitir el parámetro en claro.
- Usar superficies azul noche, acento turquesa y estados semánticos con texto e iconos. Conservar Inter, Manrope, Lucide y la jerarquía de Tayka GRC. La revisión de UI UX Pro Max orienta el contraste, el foco y la densidad de los datos.
- Derivar las muestras, los gráficos y la descarga de los colores efectivos del tema de Tailwind.

## Risks / Trade-offs

La inversión directa de colores puede ocultar etiquetas de botones o distorsionar la matriz. Comprobar pares de contraste y ejemplos reales, incluidos avisos y diálogos. Validar también la salida a una página sin tema.

## Migration Plan

La vista previa se activa únicamente en la guía. Volver al modo claro quita el atributo y el parámetro. Sin migraciones.

## Open Questions

Validación visual del propietario antes de extender la paleta. Decidir entonces si la preferencia será por dispositivo, por cuenta o automática.
