## ADDED Requirements

### Requirement: Corrección de empresas y fichas personales
Tayka GRC SHALL permitir que quienes administran Organización corrijan desde la fila de la empresa su razón social y país, y desde la ficha de una persona activa su nombre y contacto.

#### Scenario: Corregir sin alterar relaciones ni identidad de acceso
- **WHEN** un administrador abre la edición de un registro y guarda una corrección válida
- **THEN** el diálogo presenta los valores actuales y el sistema conserva el identificador, los vínculos, las asignaciones y la historia laboral
- **AND** editar la ficha no cambia el nombre visible de la cuenta, su correo, credenciales, roles ni permisos
- **AND** el cambio y su bitácora se confirman en la misma transacción, indicando actor, objeto y campos modificados sin copiar el contacto personal

#### Scenario: Rechazar cambios improcedentes
- **WHEN** se intenta editar sin autorización, sobre una baja, con una revisión obsoleta o usando una razón social duplicada
- **THEN** el servidor impide sobrescribir el registro y no asienta una edición exitosa
- **AND** el diálogo conserva los campos ante errores de validación y permite cancelar

### Requirement: Reasignar responsabilidades desde el contexto de trabajo
Tayka GRC SHALL explicar qué responsabilidades requieren intervención y permitir asignar o sustituir al titular sin abandonar la vista de origen.

#### Scenario: Distinguir un cargo vacante de un registro pendiente
- **WHEN** el oficial abre `/organizacion?tab=reasignacion`
- **THEN** «Reasignar responsabilidades» explica dónde asignar un titular y dónde corregir el cargo de un registro
- **AND** si no hay pendientes indica qué se vigila y ofrece consultar el historial de asignaciones

#### Scenario: Asignar o sustituir sin perder el contexto
- **WHEN** el oficial inicia una asignación desde una vacante o desde el historial
- **THEN** se abre un diálogo sobre el listado con empresa y cargo precargados cuando corresponda
- **AND** se puede crear un área, cargo o función permitido en otro diálogo conservando el borrador
- **AND** cancelar devuelve el foco al origen y conserva los filtros, y guardar conserva el historial sin conceder acceso

#### Scenario: Distinguir correcciones de decisiones
- **WHEN** el oficial revisa un catálogo o la matriz RACI
- **THEN** dispone de acciones visibles para editar el catálogo o cambiar los responsables de la actividad vigente en diálogo
- **AND** los accesos se gestionan mediante solicitudes y decisiones trazables sin reescribir aprobaciones, y el nombre visible sigue editable en Mi perfil
