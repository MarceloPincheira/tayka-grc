## Purpose

Evitar la pérdida de observaciones de revisión y hacer localizables los controles mediante su referencia.

## ADDED Requirements

### Requirement: Observación de revisión
El visor SHALL proteger una decisión y un comentario modificados hasta guardarlos o descartarlos explícitamente.

#### Scenario: Cierre con edición pendiente
- **WHEN** se intenta salir con Escape, aspa, fondo o cambio de versión
- **THEN** se pide confirmación y cancelar conserva los datos. El envío correcto no vuelve a pedir confirmación

### Requirement: Código de control
El buscador global SHALL reconocer el código del control además del título, con el mismo alcance de acceso.

#### Scenario: Referencia exacta
- **WHEN** se busca el código escrito en minúsculas
- **THEN** los controles autorizados con ese código tienen prioridad sin exponer coincidencias de alcances restringidos
