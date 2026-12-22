# Design

## Context

La biblioteca, las lecturas asignadas y los enlaces a versiones usan WorkDialog en modo de lectura. La vista previa y el PDF tienen límites de altura propios.

## Goals / Non-Goals

Aprovechar el área visible del navegador y mantener el tamaño de impresión. La maximización dura mientras la ficha está abierta.

## Decisions

- Mantener el diálogo nativo y alternar su geometría con estado local. La pantalla completa del navegador interferiría con Escape y ocultaría sus controles.
- Compactar la cabecera y dar más altura a las vistas acotadas al maximizar. Mantener los nodos de lectura montados conserva el PDF y el editor.
- Acercar la primera hoja cuando se maximiza desde el inicio de la ficha. Conservar el lugar si ya se está leyendo o consultando el historial.

## Risks / Trade-offs

Un título largo puede desplazar los botones. Comprobar 360 px, acceso por teclado, restauración, historial, ausencia de recargas y confirmación de descarte. Se conservan los permisos y el contenido de la versión.
