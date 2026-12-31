## Context

Un contorno global fuera de las capas de Tailwind se superpone a campos que ya gestionan el foco. La separación de cuatro píxeles pensada para acciones aisladas invade los iconos de los buscadores.

## Goals / Non-Goals

Distinguir campo, selección y acción activa. Conservar nombres accesibles, eventos, estado y validación sin cambiar el comportamiento funcional.

## Decisions

- Representar la búsqueda de un menú mediante la línea de la fila completa, incluidas la lupa y la entrada. En la cabecera se usa el borde redondeado del campo.
- Dar el indicador al contenedor cuando su entrada recibe el foco. Botones y enlaces internos mantienen su propio indicador al recibirlo.
- Mantener el indicador general para controles sin tratamiento propio. Usar los colores del sistema en modo forzado y aumentar el grosor sin cambiar la geometría.

## Risks / Trade-offs

Un contorno eliminado sin sustituto deja sin referencia a quien navega con teclado. Verificar el elemento activo y el indicador efectivo en cada caso, incluidos diálogos, errores y pantallas estrechas.

Las marcas de selección de la matriz conservan el marco de sus cuatro lados. Los porcentajes agrupados pueden pasar completos al siguiente renglón sin ensanchar la frase.
