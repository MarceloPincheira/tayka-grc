## ADDED Requirements

### Requirement: Responsabilidad institucional

Tayka GRC SHALL registrar por cargo la propiedad, la custodia, las responsabilidades permanentes y los cuatro roles RACI, vinculados al ámbito del registro.

#### Scenario: Cambio de titular

- **WHEN** la persona deja el cargo y otra lo asume
- **THEN** se conserva el cargo del registro y se evalúa la titularidad vigente en su empresa
- **AND** los actos anteriores conservan su autoría

#### Scenario: Cargo sin titular

- **WHEN** un cargo requerido por un registro queda vacante
- **THEN** el oficial puede identificar la vacante en Organización y asignar un titular sin editar el registro

#### Scenario: Datos anteriores

- **WHEN** un registro personal carece de cargo confirmado
- **THEN** se conserva su historia y se evita deducir un cargo a partir del nombre o identificador de la persona

### Requirement: Acceso y entrega

Tayka GRC SHALL resolver el destinatario por cargo y aplicar la política del recurso, la empresa y la vigencia antes de autorizar cada operación.

#### Scenario: Relevo de evidencias

- **WHEN** cambia la titularidad de una solicitud pendiente
- **THEN** cesa el acceso derivado de la asignación saliente y el nuevo titular habilitado puede atender el pendiente
- **AND** ocupar el mismo cargo en otra empresa no habilita la operación

#### Scenario: Intercambio por cargo

- **WHEN** se importan o exportan responsabilidades
- **THEN** se usa el nombre del cargo del catálogo y se rechazan las plantillas incompatibles

### Requirement: Primera decisión de aplicabilidad

Tayka GRC SHALL facilitar el alta del primer alcance y cargo desde la declaración de aplicabilidad según permisos.

#### Scenario: Catálogos incompletos

- **WHEN** faltan empresas, alcances o cargos
- **THEN** la interfaz indica cómo completar el requisito y evita selectores obligatorios sin opciones
- **AND** al crear el alcance queda seleccionado el registro creado y la decisión requiere confirmación aparte
