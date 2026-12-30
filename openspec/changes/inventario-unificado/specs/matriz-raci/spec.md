## ADDED Requirements

### Requirement: Propiedad y custodia de procesos

El inventario SHALL mostrar el propietario y el custodio de cada proceso como cargos del catálogo y permitir asignarlos con permiso de gestión para la empresa.

#### Scenario: Nuevo proceso
- **WHEN** un gestor registra un proceso desde Inventario
- **THEN** el formulario solicita el cargo propietario y el cargo custodio y ambos aparecen en la ficha y en la lista

#### Scenario: Proceso anterior
- **WHEN** un proceso existente o importado carece de custodio
- **THEN** se conserva el proceso y se indica que la custodia está pendiente
- **AND** un gestor autorizado puede asignar el cargo desde la ficha con registro en la bitácora

### Requirement: Actividades RACI para procesos

La matriz SHALL aceptar procesos como elementos con actividades por cargo.

#### Scenario: Alta de actividad
- **WHEN** el oficial selecciona un proceso al registrar una actividad
- **THEN** el editor sugiere al custodio como ejecutor R y al propietario como A
- **AND** permite ajustar las sugerencias, elegir C e I y guardar la actividad asociada a ese proceso

#### Scenario: Actividad ya registrada
- **WHEN** se cambia el propietario o el custodio del proceso
- **THEN** las actividades RACI registradas conservan su asignación hasta que el oficial edite la actividad
