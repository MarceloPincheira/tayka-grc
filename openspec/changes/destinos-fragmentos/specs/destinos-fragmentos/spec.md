## Purpose

Orientar la elección de una conexión local antes de solicitar la revisión de un fragmento.

## ADDED Requirements

### Requirement: Compatibilidad de la conexión

Asistencia local SHALL impedir solicitar una revisión con una conexión incompatible con una clasificación conocida de antemano.

#### Scenario: Tipo restringido

- **WHEN** se elige un archivo de incorporación, una capacitación, una respuesta aprobada, una decisión o un corte
- **THEN** solo se puede revisar con una conexión activa y autorizada para recibir fragmentos restringidos y se explica qué falta si la conexión elegida no sirve

#### Scenario: Cambio de tipo

- **WHEN** se cambia de tipo de fuente, incluso con un destino ya seleccionado
- **THEN** se descarta el ID anterior y se vuelve a evaluar la compatibilidad sin iniciar una solicitud
- **AND** un documento, una evidencia o una versión en revisión permiten solicitar la comprobación individual con cualquier sesión activa autorizada para contenido

#### Scenario: Clasificación retirada

- **WHEN** se retira la clasificación restringida y persiste autorización para otra clasificación
- **THEN** al cargar la página la conexión permite revisar otras clases y deja de estar disponible para fuentes que siempre requieren la retirada
- **AND** la solicitud directa sigue siendo denegada por el servidor
