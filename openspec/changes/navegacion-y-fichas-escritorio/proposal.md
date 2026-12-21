## Why

La barra lateral dispersa recorridos relacionados entre Organización, Inventario y otras secciones. En las fichas cuesta identificar el estado, el responsable y la acción pendiente porque compiten con formularios e historial.

## What Changes

- Agrupar destinos por tarea y mostrar al actor solo los accesos habilitados.
- Dar prioridad en escritorio al estado del registro y a la decisión que permite tomar, empezando por Controles y extendiendo el criterio a los demás módulos.
- Conservar enlaces existentes, flujos de trabajo, permisos y trazabilidad.

## Capabilities

### New Capabilities

- `navegacion-por-dominio` organiza destinos, enlaces directos y retorno al contexto.
- `fichas-de-trabajo` define la jerarquía de lectura y acción en consultas y ediciones.

### Modified Capabilities

Ninguna especificación archivada cambia.

## Impact

Afecta a la interfaz Vue, las propiedades de navegación compartidas por Inertia, el sistema de diseño y las pruebas. Se conservan los modelos de negocio y las políticas de las 28 funciones del alcance.
