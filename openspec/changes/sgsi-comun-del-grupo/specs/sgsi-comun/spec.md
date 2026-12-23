## Purpose

Definir una sola vez cuándo todas las sociedades forman un grupo para el SGSI y utilizar esa identidad para las vistas comunes y los documentos.

## ADDED Requirements

### Requirement: Configuración del SGSI común
El sistema SHALL permitir a la administración declarar el uso de grupo en Empresas y conservar la configuración por empresa de las instalaciones existentes hasta su activación.

#### Scenario: Alta, modificación y baja
- **WHEN** se indica que todas las empresas pertenecen al mismo grupo o consorcio para el SGSI
- **THEN** la administración confirma el nombre y una empresa de registro válida, preseleccionada cuando es la única
- **AND** al desactivar la opción vuelven los selectores de empresa y se conserva la historia de cambios sin alterar la certificación

#### Scenario: Administración documental y sociedades del alcance
- **WHEN** se elige trabajar como grupo
- **THEN** se pregunta qué empresa administrará los nuevos documentos y se explica que se usarán sus permisos y reglas de revisión, mientras las nuevas versiones llevan el nombre del grupo
- **AND** en el modo por empresa se omite esa pregunta y al volver al modo común durante la edición se conserva la selección
- **AND** en escritorio y móvil se puede ver la acción de guardar completa al elegir la empresa
- **AND** al guardar en modo común, Empresas muestra la administradora de los nuevos documentos y distingue la declaración de alcance, donde se definen las sociedades incluidas, con acceso directo para quien puede gestionarla

#### Scenario: Acceso a la declaración
- **WHEN** se abre Empresas
- **THEN** el enlace a Alcance del grupo depende del permiso global para gestionar controles
- **AND** sin permiso se explica dónde se definen las sociedades sin exponer las declaraciones

#### Scenario: Cambio no autorizado o conflictivo
- **WHEN** falta permiso o empresa válida, o la revisión está obsoleta
- **THEN** se rechaza la edición sin sobrescribir la configuración ni ampliar accesos
- **AND** un cambio de solo nombre desde un cliente anterior conserva la modalidad

### Requirement: Documentos de grupo
La Biblioteca SHALL utilizar la identidad del grupo en nuevas versiones comunes y resolver la empresa de registro de los documentos nuevos en el servidor.

#### Scenario: Crear y consultar una versión común
- **WHEN** se crea un documento con el SGSI común activado
- **THEN** se muestra el nombre del grupo sin pedir una empresa, el servidor impide cambiar su custodia mediante la entrada y la versión conserva el nombre del grupo al guardarse
- **AND** se identifica al grupo en el listado, la vista de la versión y la presentación al exportar incluso después de cambiar de nombre

#### Scenario: Plantilla y revisión de grupo
- **WHEN** la plantilla de una versión común carece de marcador del grupo
- **THEN** la vista continua y las exportaciones identifican al grupo sin duplicar el nombre ni cambiar la plantilla almacenada
- **AND** al editar la regla de aprobaciones se identifica la empresa que administra ese documento aunque otra se haya configurado después, sin divulgarla a lectores ni en la presentación del documento

#### Scenario: Historia y acceso
- **WHEN** se vuelve al modo por empresa o se crea otra versión
- **THEN** las versiones anteriores conservan su identificación y los documentos existentes conservan su empresa de registro
- **AND** el alcance común mantiene las restricciones de gestión, lectura, revisión, distribución y descarga

### Requirement: Consultas consolidadas
Las vistas generales SHALL presentar el grupo con los datos autorizados sin pedir una empresa particular en el flujo común.

#### Scenario: Consultar y actuar
- **WHEN** se abre el resumen, indicadores, controles o seguimiento de evidencias en modo común
- **THEN** se identifica el grupo y no se pide empresa para consultar el conjunto
- **AND** los enlaces acotados respetan su destino, los registros por filial mantienen su responsable y una declaración incompleta no se presenta como alcance completo

#### Scenario: Servicio sin alcance común declarado
- **WHEN** se crea un alcance de servicio en modo común
- **THEN** se distingue la ausencia de declaración de una declaración parcial y nunca se selecciona por defecto una sociedad concreta cuando falta la declaración

#### Scenario: Listados transversales
- **WHEN** se consulta la búsqueda, el inventario, los activos de personas o los listados de riesgos, acciones y auditorías en modo común
- **THEN** se muestra el grupo sin selector de empresa en la consulta general y se siguen distinguiendo las empresas de los registros operativos
- **AND** se reconoce y se puede limpiar un filtro de empresa presente en un enlace o vista guardada
