## Purpose

Facilitar la consulta y revisión de las versiones autorizadas de los documentos del sistema desde un mismo punto de entrada en Cumplimiento.

## ADDED Requirements

### Requirement: Biblioteca por tarea y permiso
La aplicación SHALL reunir la revisión y la gestión de versiones en Biblioteca y mostrar a cada cuenta solo las vistas autorizadas.

#### Scenario: Acceso de revisión
- **WHEN** una persona con permiso de revisión y acceso a Biblioteca abre Documentos
- **THEN** ve «Políticas, procedimientos y anexos», la indicación de que una versión publicada y vigente se puede asociar al evaluar un control y la pestaña Revisión documental
- **AND** el menú lateral muestra una sola entrada de Biblioteca y el buscador permite abrir la revisión

#### Scenario: Aviso de versión
- **WHEN** la persona abre una revisión mediante la pestaña o un enlace a una versión autorizada
- **THEN** se activan Biblioteca y Revisión documental, se conserva el destino y puede volver a Documentos
- **AND** si hay cambios pendientes puede cancelar la salida sin perderlos y durante el guardado se impide el cambio de pestaña

#### Scenario: Acceso limitado
- **WHEN** la cuenta solo tiene lectura
- **THEN** puede consultar sus lecturas sin ver revisión, plantillas ni gestión en las pestañas o el buscador

#### Scenario: Pantalla estrecha
- **WHEN** se cambia de Documentos a Revisión documental en un teléfono
- **THEN** las pestañas se pueden usar sin desbordar el ancho de la página
