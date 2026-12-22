# Design

## Context

Según GRC-alcance-funcional.md y Tayka-GRC-arquitectura.md, la ficha personal, el vínculo laboral, la cuenta y las asignaciones son independientes. Una persona puede ejercer un cargo en otra empresa del grupo.

## Goals / Non-Goals

Ubicar y mantener los cargos desde el directorio. Permitir al oficial consultar la nómina operativa junto a los activos. Los activos de información y sistemas conservan la edición, valoración y dependencias existentes.

## Decisions

- Reutilizar el editor de asignaciones desde la ficha. Las correcciones y bajas siguen sus acciones y auditoría habituales.
- Obtener datos al abrir la vista de personas mediante Position::current y el alcance por empresa. Agrupar por persona y empresa con cargos únicos. Usar el mismo permiso de consulta de asignaciones que Organización.
- Mantener la consulta separada de las filas editables, los permisos por activo individual y las exportaciones. Solicitar nombres únicamente en esta vista y enlazar la ficha original.

## Risks / Trade-offs

La consulta refleja la vigencia al cargar. Una vista que quede abierta debe actualizarse tras cambios en otra sesión. Queda abierta la eventual delegación de esta consulta fuera del rol de oficial, así como el tratamiento específico de riesgos sobre personas.
