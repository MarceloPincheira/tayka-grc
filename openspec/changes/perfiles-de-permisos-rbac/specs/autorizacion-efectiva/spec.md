## Purpose

Resolver cada operación sobre un objeto dentro del ámbito vigente, independientemente del canal por el cual se intente.

## ADDED Requirements

### Requirement: Autorización por operación
El sistema SHALL denegar operaciones desconocidas o sin autorización vigente, evaluar cada permiso con su propio ámbito y exigir las condiciones del objeto. Las reglas de negocio prevalecen sobre la combinación de perfiles.

#### Scenario: Permisos de empresas distintas
- **WHEN** una persona puede consultar controles en una empresa y evaluar controles en otra
- **THEN** el sistema le permite evaluar solo en la segunda y cambiar un filtro, URL o identificador enviado no amplía el acceso

#### Scenario: Segregación y expedientes
- **WHEN** una persona con varias asignaciones intenta aprobar su evidencia bajo segregación, verificar su propia ejecución o consultar un expediente asociado a dos tratamientos con autorización para uno
- **THEN** cada operación se deniega y la respuesta evita revelar datos del tratamiento fuera de alcance

#### Scenario: Autoridad protegida
- **WHEN** un perfil incluye todas las operaciones configurables
- **THEN** siguen siendo obligatorias las condiciones de cargo vigente, participación, firma y rol protegido que correspondan
- **AND** el nombre del perfil, la empresa contratante y el acceso al menú jamás confieren esas facultades

#### Scenario: Una petición intenta modificar varios campos
- **WHEN** el responsable de una acción con P05 intenta cambiar el plazo, reasignarla o completarla al enviar un avance
- **THEN** se rechaza el conjunto de cambios sin actualizar campos parciales
- **AND** un avance permitido sin esos cambios se registra y la corrección que requiere verificación independiente continúa abierta

#### Scenario: Datos compartidos entre filiales
- **WHEN** un gestor con un perfil personalizado de inventario en una empresa modifica los servicios autorizados e intenta editar la identidad corporativa del proveedor
- **THEN** puede guardar la operación local y se deniega la edición corporativa en una solicitud separada

#### Scenario: Protección independiente de datos personales
- **WHEN** alguien tiene permiso de conservación sobre un tratamiento y carece de acceso a los expedientes de derechos de las personas
- **THEN** puede registrar la conservación y no puede consultar los casos, sus respaldos ni sus totales

### Requirement: Mantenimiento del SGSI y auditoría de solo lectura
P01 SHALL habilitar al OSI para la operación cotidiana del SGSI y la gestión de auditorías. El sistema SHALL limitar al auditor a consultar el contenido liberado de su expediente y denegar toda modificación del SGSI, con independencia del canal.

#### Scenario: Operación del OSI
- **WHEN** el OSI mantiene los documentos y controles, solicita evidencias, evalúa riesgos, coordina acciones o prepara la auditoría
- **THEN** puede trabajar con P01 sin asignarse los perfiles de los responsables
- **AND** la aprobación del trabajo propio sigue bloqueada cuando corresponda la segregación

#### Scenario: Expediente delimitado
- **WHEN** el auditor interno o externo consulta una auditoría vigente para la que fue designado
- **THEN** solo ve el expediente, los hallazgos y los respaldos que el OSI habilitó para esa revisión
- **AND** se excluyen otras auditorías, información no liberada y los módulos de origen incluso por búsqueda o enlace directo
- **AND** al revocar o vencer el acceso dejan de estar disponibles las vistas y los archivos protegidos

#### Scenario: Hallazgos y escrituras
- **WHEN** el auditor intenta crear una auditoría, registrar o editar un hallazgo, revisar formalmente una prueba, aprobar evidencia, adjuntar archivos, cambiar, cerrar o borrar datos
- **THEN** el servidor rechaza la operación incluso por petición directa, lote, trabajo diferido o asistente y conserva los datos de negocio
- **AND** el OSI puede registrar y seguir los hallazgos comunicados por el auditor con su propia identidad y la procedencia de la observación

#### Scenario: Cierre anticipado de una auditoría
- **WHEN** una persona con `audits.close` confirma el cierre de una auditoría en curso dentro de su alcance
- **THEN** se conservan el período original, la fecha efectiva y el autor del cierre en el registro y la bitácora
- **AND** termina inmediatamente la lectura de auditores internos y externos, incluido el expediente de respaldos
- **AND** se impiden nuevas designaciones, ediciones y registros de hallazgos en la auditoría cerrada
- **AND** consultar, editar o registrar hallazgos por sí solos no permiten cerrarla

### Requirement: Coherencia entre canales
El sistema SHALL aplicar el mismo alcance antes de proyectar registros, contar, paginar, buscar, generar archivos y ejecutar tareas, y volver a comprobarlo en las descargas y operaciones diferidas.

#### Scenario: Alcance restringido
- **WHEN** se concede lectura de una sola ficha de inventario
- **THEN** las listas, resultados, avisos y detalles permiten encontrar solo la ficha autorizada, sin revelar homónimos ni fichas de otro tipo con el mismo número
- **AND** un agregado corporativo sigue su propia autorización y no abre el detalle restringido

#### Scenario: Exportación y procesamiento diferido
- **WHEN** se solicita una exportación y vence el permiso del módulo antes de ejecutar el trabajo o servir el archivo
- **THEN** se impide el paso correspondiente, incluso con permiso de intercambio vigente y enlace emitido previamente

#### Scenario: Autorización de asistentes
- **WHEN** un conector autorizado consulta información después de revocar la última concesión que permitía verla
- **THEN** la conexión no conserva el acceso a ese contenido y las propuestas de asistencia local vuelven a validar el permiso al confirmarse

#### Scenario: Historial de un canal desactivado
- **WHEN** se desactiva el chat de una empresa
- **THEN** los participantes con permiso vigente siguen consultando el historial autorizado en modo de lectura y no pueden publicar mensajes nuevos

### Requirement: Explicación y trazabilidad
El sistema SHALL explicar a cada titular sus permisos efectivos, fuentes, ámbito y vigencia y permitir solo al OSI anticipar el efecto de una asignación sin otorgarla. Las operaciones críticas y su registro SHALL confirmarse juntas.

#### Scenario: Vista previa y datos protegidos
- **WHEN** el OSI compara una concesión propuesta con los accesos de la cuenta
- **THEN** distingue permisos nuevos, repetidos y bloqueados por condiciones sin suplantar al usuario, consultar sus expedientes ni modificar permisos

#### Scenario: Error de registro
- **WHEN** falla la bitácora durante una publicación, asignación o revocación
- **THEN** se revierte la operación y no se emiten avisos de éxito

#### Scenario: Historial verificable
- **WHEN** se consulta una concesión anterior a la publicación de una nueva versión
- **THEN** se identifican versión y permisos aprobados entonces, solicitante, autoridad decisora, beneficiario, ámbito, fechas, motivo y resultado, incluidas las bajas

### Requirement: Continuidad del acceso existente
La transición SHALL preservar el alcance real de las concesiones vigentes compatibles con las reglas de administración exclusiva y lectura de auditoría y dejar toda discrepancia registrada para resolución antes de habilitar el nuevo mecanismo.

#### Scenario: Migración repetible
- **WHEN** se ensaya dos veces la migración en una copia aislada con concesiones antiguas, suplencias, asignaciones por cargo y auditoría externa
- **THEN** se conservan los identificadores e historial y se obtiene el mismo resultado en ambas ejecuciones sin crear perfiles implícitos para los usuarios
- **AND** los permisos ambiguos permanecen bloqueados y cualquier diferencia inesperada impide activar la versión

#### Scenario: Diferencias intencionales de autoridad
- **WHEN** se detectan trámites administrativos iniciados por técnicos o accesos de auditoría incompatibles con la lectura
- **THEN** se preserva la historia y se exige revisión del OSI antes de habilitarlos bajo el nuevo régimen
- **AND** quedan excluidos la gestión de accesos por técnicos, el acceso general del comité a campañas y cualquier escritura del auditor

### Requirement: Importación de marcos por un operador autorizado

El sistema SHALL limitar la instalación web de referencias al permiso corporativo de importación. La entrada técnica de instalación por consola permanece restringida al operador del host y registra su origen sin atribuir una cuenta web.

#### Scenario: Lote por sesión
- **WHEN** una cuenta con consulta de marcos, pero sin permiso de importación, intenta instalar el lote incluso indicando un OSI como remitente
- **THEN** se rechaza antes de interpretar el contenido
- **AND** una cuenta habilitada con ambos permisos puede instalar el lote verificado y queda identificada por su propia sesión sin guardar el contenido en la bitácora
