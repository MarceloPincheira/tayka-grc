## Context

La función 10 del alcance y la tarea 4.5 relacionan las actividades con los activos, proveedores y clientes del inventario. Las versiones de una actividad se identifican por el tipo, el elemento y el nombre exacto.

## Goals / Non-Goals

Comparar los repartos vigentes, revisar los anteriores y abrir el editor desde el contexto de una actividad. La estructura de responsabilidades y la política del oficial se conservan.

## Decisions

- Usar una tabla semántica. Cada asignación aporta una fila y cada cargo utilizado una columna. Un cargo puede reunir varias letras. Los nombres de titulares históricos quedan separados de las columnas de cargos.
- Mantener el contexto al recorrer una tabla ancha fijando la primera columna y limitando el desplazamiento a la tabla. Combinar letras, leyenda y etiquetas accesibles.
- Usar un diálogo de creación o cambio. Mantener fijos tipo, elemento y actividad al sustituir el reparto.
- Reutilizar exclusivamente las propiedades que Organización entrega al oficial y la escritura transaccional existente.

## Risks / Trade-offs

El número de columnas depende de los resultados filtrados. En pantallas pequeñas la tabla requiere desplazamiento horizontal. Debe poder recorrerse por teclado y táctil. Una versión cerrada se presenta como historial de solo lectura.

## Migration Plan

La compilación de la interfaz actualiza la vista existente sin migrar ni volver a cargar los datos.

## Open Questions

Ninguna para esta vista.
