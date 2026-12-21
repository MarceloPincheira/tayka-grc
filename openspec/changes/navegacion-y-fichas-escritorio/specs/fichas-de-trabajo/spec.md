## ADDED Requirements

### Requirement: Lectura y decisión sobre un control
La ficha de control SHALL ofrecer en escritorio un panel lateral que preserve la lista de origen. Se distinguirán aplicabilidad, implementación y verificación, empresa, servicio, período, cargo responsable y próxima revisión, indicando la ausencia de datos. La operación prioritaria dependerá del estado y los permisos.

#### Scenario: Control evaluado
- **WHEN** se abre desde Cobertura, Aplicabilidad o Madurez
- **THEN** el resumen muestra la evaluación correspondiente al alcance, fecha, nivel actual, objetivo, brecha, justificación y referencias disponibles, con proyección solo si existe
- **AND** el nivel cero se distingue de un control sin evaluar

#### Scenario: Próxima acción
- **WHEN** se consulta un control
- **THEN** se prioriza asignar cargo si falta, solicitar evidencia si se necesita respaldo o registrar evaluación, según permisos y vigencia
- **AND** el actor de solo lectura puede consultar sin recibir acciones de modificación indebidas

#### Scenario: Información secundaria y edición
- **WHEN** se consultan evidencias, historial, orientación normativa, riesgos o comité
- **THEN** se llega por secciones Resumen, Evidencias, Historial y Vínculos sin recorrer un formulario
- **AND** al editar se separan lectura y formulario, hay una salida clara, se advierte antes de descartar cambios y se protege el envío en curso

### Requirement: Prioridad por flujo en los demás módulos
El sistema SHALL presentar en primer lugar la identidad, los datos que determinan el estado y el siguiente paso autorizado de cada registro. Mostrará responsable, alcance y plazo donde existan. Los detalles secundarios se consultan a demanda y las decisiones sensibles conservan su confirmación.

#### Scenario: Riesgo y ejecución
- **WHEN** se consulta un riesgo, acción, incidente, auditoría o sesión de comité
- **THEN** se reconoce la situación y el siguiente paso según la evaluación, avance, seguimiento, hallazgos abiertos o turno de decisión
- **AND** se conserva la matriz visible y se prioriza el vencimiento más próximo entre compromisos pendientes y plazo interno de una acción

#### Scenario: Personas y autorizaciones
- **WHEN** se abre una ficha personal o se revisan accesos
- **THEN** se distingue situación de la persona, cuenta y permisos, las acciones sensibles quedan separadas y una asignación de cargo por sí sola no concede privilegios

#### Scenario: Cumplimiento y terceros
- **WHEN** se consulta una solicitud, documento, registro de inventario o cuestionario
- **THEN** el actor identifica su estado o contexto, plazos y acción pertinente antes del historial, dependencias o versiones anteriores

#### Scenario: Operación cotidiana
- **WHEN** se usan Resumen, Indicadores, Bandeja, Comunicaciones, búsqueda, Bitácora, perfil o Excel
- **THEN** se distingue el contexto y la tarea principal de cada vista, los filtros o detalles secundarios permanecen disponibles y se respetan los estados de solo lectura

#### Scenario: Densidad y accesibilidad
- **WHEN** se consulta una ficha lateral a 1280 × 720 o 1440 × 900
- **THEN** se identifica el estado y el próximo paso sin recorrer el historial, el contenido largo permite desplazarse y el cierre con teclado o fondo respeta cambios pendientes
