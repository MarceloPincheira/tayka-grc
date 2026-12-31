# Spec Delta

## Purpose

Permitir que el OSI investigue una actuación inesperada sobre el SGSI, sepa qué cambió y compruebe la integridad de la evidencia disponible.

## ADDED Requirements

### Requirement: Identidad y resultado verificables

El sistema SHALL registrar instante, origen, cuenta autenticada cuando exista, correlación generada por el servidor, acción, objeto y resultado. Una entrada del cliente nunca determina la autoría ni la correlación.

#### Scenario: Acceso permitido o denegado
- **WHEN** el OSI, Dirección, responsable de controles, gestor de riesgos, responsable de acciones, auditor, técnico, comité o titular de un perfil personalizado consulta una ruta del sistema o intenta una operación sin derecho
- **THEN** se conserva el resultado real con la cuenta de sesión, incluidos los rechazos de acceso y fallos de validación
- **AND** el intento rechazado no produce una modificación de negocio ni hereda la identidad de otra petición

#### Scenario: Sesión y origen técnico
- **WHEN** se inicia o cierra sesión, falla la autenticación o se procesa una tarea en segundo plano
- **THEN** se distingue un evento autenticado de un intento fallido o un proceso técnico y no se almacena el secreto ni una identidad aportada en el formulario

### Requirement: Reconstrucción de cambios

El sistema SHALL registrar altas, modificaciones, eliminaciones y vaciados de las tablas de negocio y autorizaciones dentro de la transacción. El detalle mostrará campos afectados y valores previos y posteriores seguros. Los datos reservados se indicarán sin reproducirlos.

#### Scenario: Modificación inesperada con sesión
- **WHEN** una cuenta cambia el avance de una acción o modifica una asignación y envía un identificador ajeno
- **THEN** se distinguen la cuenta realmente autenticada, el registro, la fecha y el antes y después del campo autorizado
- **AND** se puede recuperar la petición y el evento de negocio relacionados, y los cambios de privilegios quedan señalados para revisión

#### Scenario: Identidad propuesta por un cliente
- **WHEN** una petición de escritura web o de API contiene el campo reservado `actor_id`
- **THEN** se señala la identidad descartada con su correlación sin almacenar el valor suministrado
- **AND** se conserva por separado el resultado de la petición, tanto si la operación se autoriza como si se rechaza

#### Scenario: Modificación sin aplicación
- **WHEN** se altera directamente un registro, se elimina o vacía una tabla de negocio, o se modifica un evento funcional ya registrado
- **THEN** se identifica la tabla, la acción, el rol de conexión y la referencia de fila cuando existe y se señala para investigar
- **AND** sin contexto de aplicación no se atribuye el hecho a un usuario del SGSI

#### Scenario: Datos sensibles y reversión
- **WHEN** una operación cambia secretos, texto privado o archivos, se cancela o falla su registro obligatorio
- **THEN** no quedan valores confidenciales en el registro técnico ni se confirma un cambio sin su evidencia
- **AND** una transacción revertida no aparece como modificación confirmada

#### Scenario: Campos homónimos
- **WHEN** un simulacro guarda un resultado de texto libre que parece un código breve
- **THEN** el campo aparece como reservado aunque otra tabla use ese mismo nombre para un estado técnico

#### Scenario: Autorización efectiva
- **WHEN** se retira o reemplaza un permiso de la versión de un perfil
- **THEN** el OSI puede distinguir el permiso y la versión afectados, incluso en tablas con clave compuesta, y el código de otros tipos de registro permanece reservado

### Requirement: Consulta restringida y detección

El sistema SHALL permitir al OSI y a quienes tengan consulta corporativa de bitácora filtrar los eventos por autor, objeto, operación, correlación y señal de revisión. Solo el OSI podrá consultar las diferencias de datos.

#### Scenario: Investigación por permisos
- **WHEN** el OSI selecciona una señal y sigue su correlación
- **THEN** puede identificar los cambios y resultados vinculados sin alterar el registro
- **AND** el lector autorizado recibe únicamente metadatos y el resto, incluido P06, carece de acceso incluso por URL directa

### Requirement: Protección y comprobación de evidencia

El sistema SHALL impedir edición, eliminación y vaciado ordinarios del registro técnico, comprobar la continuidad de las huellas y contrastarlas con un comprobante autenticado que se puede custodiar externamente.

#### Scenario: Alteración del historial
- **WHEN** se verifica un historial válido y luego se simulan en aislamiento una edición privilegiada, la eliminación de una entrada o la pérdida del tramo final
- **THEN** el verificador distingue el historial íntegro de cada alteración y termina con error ante pérdida o incoherencia respecto al comprobante
- **AND** permite agregar eventos posteriores sin invalidar un comprobante anterior y rechaza un comprobante alterado

#### Scenario: Cobertura operativa
- **WHEN** la verificación detecta una tabla de negocio sin supervisión o una protección inactiva
- **THEN** falla e identifica la brecha sin imprimir información de negocio

#### Scenario: Custodia y operación
- **WHEN** se usan varias conexiones, se restaura una copia o se consulta la configuración de acceso a la escritura del historial
- **THEN** se puede validar la continuidad después de la concurrencia y contrastar la restauración con el comprobante de origen
- **AND** el permiso de invocar la función de registro no se otorga a todos los roles de la base por omisión
