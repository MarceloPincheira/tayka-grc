## ADDED Requirements

### Requirement: Altas y correcciones dentro de la vista
Tayka GRC SHALL abrir en diálogos las altas de riesgos, acciones, incidentes y auditorías desde su listado. Las fichas extensas, los ciclos de evaluación, la preparación de cuestionarios y las entregas seguirán disponibles como páginas.

#### Scenario: Mantener el contexto de trabajo
- **WHEN** una persona autorizada abre el alta desde una lista filtrada
- **THEN** el diálogo mantiene la lista de origen y los filtros al guardar o cancelar
- **AND** si hay cambios sin enviar solicita confirmación antes de descartarlos y un error de validación permite corregir los campos en el diálogo.

#### Scenario: Corregir desde el expediente
- **WHEN** la persona abre un escenario, una acción pendiente, un incidente sin cerrar, una auditoría que no haya terminado o un cuestionario sin revisar y dispone de permisos de gestión
- **THEN** puede corregir su título desde la cabecera en un diálogo con el título actual y volver a la misma ficha
- **AND** en riesgos puede cambiar el cargo propietario sin abrir la evaluación.

### Requirement: Títulos sujetos a permisos e historial
Tayka GRC SHALL comprobar en el servidor gestión, registro, sociedad, estado y título anterior al realizar una corrección y registrar en bitácora el cambio de título sin modificar datos de evaluación, autorías, vínculos ni plazos.

#### Scenario: Edición incompatible o simultánea
- **WHEN** se intenta corregir un título desactualizado o vacío, un registro ajeno, una acción completada, un incidente cerrado, una auditoría terminada o de solo lectura o un cuestionario revisado
- **THEN** se rechaza la corrección sin alterar el expediente ni su historial.

#### Scenario: Edición válida e idempotente
- **WHEN** se corrige el título de un registro editable de la sociedad autorizada
- **THEN** se conserva el identificador y se audita una vez la corrección real
- **AND** guardar el mismo título no crea otro evento.

### Requirement: Operaciones breves de comité y de terceros
Tayka GRC SHALL presentar en diálogos la edición de un asunto editable y la asignación de una pregunta desde el expediente correspondiente.

#### Scenario: Conservar las reglas de revisión
- **WHEN** se entra a la agenda o a una pregunta
- **THEN** los controles de edición se ofrecen solo al actor autorizado y en el estado permitido
- **AND** se conservan las restricciones del servidor sobre votaciones, revisiones y entregas y los valores vigentes de la asignación que estén disponibles.
