# Spec Delta

## Purpose

Incorporar seguridad verificable al desarrollo, despliegue y operación de Tayka GRC, con trazabilidad a OWASP Top 10:2025, amenazas ATT&CK pertinentes y salvaguardas CIS Controls v8.1 aplicables. Esta capacidad protege Tayka GRC; es distinta del módulo que permite a sus usuarios gestionar CIS Controls para su organización. No se afirma conformidad ni cobertura total.

## ADDED Requirements

### Requirement: Autorización y destinos externos (OWASP A01)
El sistema SHALL comprobar autorización en cada operación y recurso, incluso consultas, exportaciones y trabajos, y restringir los destinos de solicitudes externas según su necesidad autorizada.

#### Scenario: Recurso fuera de alcance
- **WHEN** una cuenta autenticada intenta acceder a un recurso o exportación fuera de su alcance
- **THEN** se deniega el acceso y no se devuelve el contenido protegido.

#### Scenario: Destino externo no autorizado
- **WHEN** una función con conexiones salientes recibe un destino fuera de la política autorizada
- **THEN** se rechaza la conexión y se registra el evento sin datos sensibles.

### Requirement: Configuración segura (OWASP A02)
La instalación SHALL aplicar configuraciones seguras y verificables a servicios, accesos administrativos, almacenamiento y entornos, evitando secretos o modo de depuración expuestos.

#### Scenario: Configuración de producción
- **WHEN** se revisa la configuración de una instalación de producción
- **THEN** los controles de configuración identifican depuración activa, acceso administrativo expuesto o secretos incluidos en artefactos de distribución.

### Requirement: Cadena de suministro (OWASP A03)
El proceso de desarrollo SHALL mantener inventario de componentes, versiones y fuentes, controlar cambios en dependencias y gestionar alertas y correcciones con trazabilidad.

#### Scenario: Dependencia con alerta
- **WHEN** se detecta una alerta de dependencia aplicable
- **THEN** queda registrada para evaluación, responsable y seguimiento de corrección o aceptación documentada.

### Requirement: Protección de información sensible (OWASP A04)
La aplicación SHALL proteger la información sensible en tránsito y reposo y usar mecanismos y bibliotecas establecidas y configuraciones vigentes, sin diseñar algoritmos propios.

#### Scenario: Almacenamiento o transporte
- **WHEN** se revisan las configuraciones de protección de datos, credenciales y comunicaciones
- **THEN** se comprueba el uso de mecanismos aprobados y la ausencia de secretos en registros y artefactos distribuidos.

### Requirement: Validación y tratamiento de entradas (OWASP A05)
La aplicación SHALL validar entradas y usar consultas parametrizadas y tratamiento apropiado de salida según contexto para prevenir interpretación no autorizada de datos.

#### Scenario: Entrada no confiable
- **WHEN** se procesa una entrada con caracteres que podrían alterar una consulta o una vista
- **THEN** la entrada se trata como dato, no modifica la operación pretendida y la salida se presenta de forma segura.

### Requirement: Diseño seguro (OWASP A06)
El equipo SHALL mantener un modelo de amenazas para activos, límites de confianza, flujos y operaciones críticas, con riesgos, decisiones y controles revisables.

#### Scenario: Cambio de flujo crítico
- **WHEN** cambia un flujo que afecta permisos, evidencias o integraciones
- **THEN** se revisan sus amenazas y controles antes de aprobar la entrega y se documenta la decisión.

### Requirement: Autenticación y sesiones (OWASP A07)
El sistema SHALL exigir TOTP o un código de recuperación válido de un solo uso, proteger las sesiones, limitar intentos de autenticación y registrar eventos pertinentes sin revelar secretos.

#### Scenario: Cuenta desactivada
- **WHEN** una cuenta desactivada intenta autenticarse o utilizar una sesión previa
- **THEN** se deniega el acceso y se registra el intento sin revelar credenciales.

### Requirement: Integridad de software y datos (OWASP A08)
El proceso SHALL verificar procedencia e integridad de artefactos de distribución y el sistema SHALL conservar la integridad de versiones documentales y decisiones históricas.

#### Scenario: Artefacto no verificado
- **WHEN** un artefacto de distribución no supera la verificación de integridad definida para la entrega
- **THEN** se bloquea su promoción y se conserva el resultado para revisión.

### Requirement: Eventos y alertas (OWASP A09)
El sistema SHALL registrar eventos relevantes para seguridad y disponer de mecanismos configurables de alerta y revisión, sin exponer credenciales ni contenido sensible innecesario.

#### Scenario: Evento relevante de seguridad
- **WHEN** se produce un acceso denegado relevante o un cambio de privilegios
- **THEN** se conserva un registro consultable por personal autorizado y se aplica la política de alerta configurada.

### Requirement: Tratamiento de fallos (OWASP A10)
El sistema SHALL manejar errores y fallos de dependencias sin revelar detalles internos ni conceder acceso por defecto, preservando integridad de operaciones críticas.

#### Scenario: Fallo de autorización o auditoría
- **WHEN** falla la comprobación de autorización o el registro obligatorio de una operación crítica
- **THEN** no se confirma la operación, se devuelve un error seguro y se conserva la información diagnóstica autorizada cuando sea posible.

### Requirement: Amenazas ATT&CK aplicables
El equipo SHALL vincular técnicas pertinentes de ATT&CK con escenarios defensivos, responsables y pruebas autorizadas, sin afirmar cobertura total de la matriz.

#### Scenario: Escenario de cuenta válida
- **WHEN** se revisa el riesgo de uso indebido de una cuenta válida
- **THEN** se comprueban controles de acceso, desactivación y registros para el escenario documentado T1078 y se registra el resultado.

### Requirement: Salvaguardas CIS para el proyecto
El equipo SHALL seleccionar y documentar salvaguardas CIS Controls v8.1 aplicables a desarrollo y operación, sus responsables y evidencias; las decisiones de aplicación y excepciones SHALL quedar registradas.

#### Scenario: Revisión de salvaguarda
- **WHEN** se revisa una salvaguarda seleccionada
- **THEN** se identifica su alcance, responsable, prueba o evidencia y estado, sin declarar cumplimiento antes de verificarlo.

### Requirement: Evidencia y verificación de seguridad
El equipo SHALL mantener la matriz de seguridad, enlazar controles con pruebas y evidencias reales, y registrar fecha, resultado, versión y responsable; los casos no ejecutados SHALL permanecer pendientes.

#### Scenario: Control sin prueba ejecutada
- **WHEN** se consulta un control planificado sin resultado verificable
- **THEN** se muestra como pendiente, sin afirmar que se ha implementado o validado.

### Requirement: Cambiar el autenticador personal
El sistema SHALL permitir reemplazar el autenticador desde Mi perfil, Seguridad, sin dejar la cuenta sin segundo factor durante el cambio.

#### Scenario: Verificar a quien solicita el cambio
- **WHEN** una persona con segundo factor activo solicita un nuevo autenticador
- **THEN** debe confirmar su contraseña y el código de la aplicación actual o un código de recuperación válido de un solo uso. Hay límite de intentos. El actor se identifica desde la sesión vigente y se rechazan identidades enviadas por el cliente.
- **AND** la aplicación solo revela la nueva clave temporal y su QR a la sesión reautenticada, sin guardarlos en historial de navegación, caché ni bitácora.

#### Scenario: Verificar el nuevo autenticador
- **WHEN** se confirma con un código válido de la nueva aplicación dentro de los diez minutos y en la misma sesión
- **THEN** se sustituyen el secreto y los códigos de recuperación en una transacción, se muestran los nuevos códigos una sola vez, se invalidan las otras sesiones y se registra y notifica el cambio sin secretos.
- **AND** cancelar, introducir un código incorrecto, cambiar de cuenta, caducar la solicitud o intentar reutilizarla no sustituye el autenticador activo. El cambio de versión de sesión invalida la solicitud pendiente.
