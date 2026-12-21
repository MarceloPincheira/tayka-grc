## Context

El menú limita el acceso a cada módulo. Dentro del listado, el servidor identifica qué registros puede modificar el actor. Las políticas siguen siendo la autoridad al guardar.

## Goals / Non-Goals

Dar acceso directo al trabajo frecuente manteniendo historial, ámbito y filtros. Conservar las vistas completas para expedientes, matrices, análisis y procesos por pasos. Evitar ediciones de hechos históricos, firmas, mediciones pasadas o mensajes enviados.

## Decisions

- Usar acciones con texto visible y nombre accesible inequívoco. Reutilizar los diálogos, campos, colores y botones de Tayka GRC. Conservar la selección al validar. Al cancelar, descartar el borrador de la operación, sin modificar los datos persistidos.
- Reutilizar reglas de autorización y validación. Aceptar solo campos de la operación. Mantener las asociaciones no editables y registrar cambios en bitácora dentro de la transacción. Volver a consultar el recurso al guardar.
- Los indicadores conservan la empresa. Una vez registrados valores, la unidad y el tipo se mantienen para no reinterpretar la serie. Una medida con ejecuciones conserva sus instrucciones y resultados originales.
- «Reasignar responsabilidades» conserva el enlace anterior y se puede hallar buscando «vacantes». Distinguir la persona titular de las tareas que quedan sin asignar.
