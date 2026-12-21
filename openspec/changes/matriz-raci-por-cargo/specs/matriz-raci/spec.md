## ADDED Requirements

### Requirement: Comparación RACI por cargo

Tayka GRC SHALL mostrar al oficial la matriz RACI con actividades y elementos en filas y cargos en columnas, distinguiendo cada rol mediante su letra y una leyenda.

#### Scenario: Reparto múltiple

- **WHEN** el mismo cargo responde por el resultado y debe ser informado
- **THEN** en su columna aparecen A e I en la misma fila y las celdas sin responsabilidad se distinguen de las asignadas

#### Scenario: Consulta de versiones

- **WHEN** el oficial filtra la matriz e incluye el historial
- **THEN** se ven los periodos de las versiones coincidentes y solo se permite cambiar la vigente
- **AND** los registros sin cargo identificado quedan visibles sin convertir personas en cargos

#### Scenario: Actualización desde una actividad

- **WHEN** el oficial cambia el reparto desde la fila de un activo, proveedor o cliente
- **THEN** se conserva la actividad y el elemento, se muestran los cargos de la nueva versión y se conserva la anterior

#### Scenario: Matriz ancha

- **WHEN** los cargos no caben en pantalla
- **THEN** se pueden recorrer todas las columnas manteniendo identificada cada actividad sin ensanchar la página
