## ADDED Requirements

### Requirement: Tareas operativas desde su registro
La aplicación SHALL presentar las tareas de seguimiento desde las fichas que las originan y retirar la página Relaciones y eficacia.

#### Scenario: Impacto desde una ficha
- **WHEN** se exploran relaciones desde un activo, proveedor, control, riesgo, acción, incidente o auditoría visible
- **THEN** se puede recorrer el impacto autorizado entre módulos, con el motivo de cada vínculo y acceso al destino
- **AND** el servidor deniega orígenes invisibles y excluye destinos invisibles

#### Scenario: Correcciones, revisiones y lecciones
- **WHEN** se abre una prueba aprobada con pasos fallidos
- **THEN** puede asociarse o crearse su acción correctiva en la prueba
- **AND** la investigación, la ejecución y la comprobación independiente quedan disponibles en la ficha de la acción
- **AND** la acción vencida conserva su escalamiento, la excepción su respaldo compensatorio, el servicio del proveedor su reevaluación y Accesos sus campañas
- **AND** se pueden consultar y registrar lecciones en la ficha del incidente, auditoría o acción con los permisos e historial vigentes

#### Scenario: Sugerencias en la pregunta
- **WHEN** una pregunta tiene una propuesta propia respaldada por fuentes vigentes
- **THEN** su editor permite revisar fuentes, editar, descartar o usar el borrador en la respuesta
- **AND** no se confirma automáticamente la respuesta ni se entrega al tercero

#### Scenario: Destinos y compatibilidad
- **WHEN** un aviso nuevo o anterior señala una excepción, un servicio o una campaña de accesos
- **THEN** la bandeja abre el registro o sección autorizada correspondiente y Mi trabajo muestra las revisiones pendientes del oficial
- **AND** los enlaces anteriores al mapa abren el origen identificado y los enlaces generales conducen a un módulo vigente
- **AND** el menú, el buscador y la ruta web dejan de ofrecer Relaciones y eficacia
