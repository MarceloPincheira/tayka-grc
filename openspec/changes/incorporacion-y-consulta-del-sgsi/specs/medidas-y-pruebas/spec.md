## ADDED Requirements

### Requirement: Medida operativa compartida
Tayka GRC SHALL permitir que quien administra controles defina una medida con nombre, cargo responsable, procedimiento, pasos de comprobación, periodicidad en días y primera revisión. La medida podrá atender varias decisiones aplicables sin duplicar su definición.

#### Scenario: Aplicación en varias sociedades
- **WHEN** el administrador vincula dos controles y dos sociedades mediante sus decisiones vigentes
- **THEN** Controles muestra una ficha de la medida con sus aplicaciones y permite consultar cada control, sociedad, servicio y período
- **AND** la consulta restringida excluye vínculos, resultados y cantidades de ámbitos no autorizados

#### Scenario: Configuración inválida
- **WHEN** el usuario carece de permiso de administración o selecciona una decisión inexistente, excluida o fuera de período
- **THEN** se rechaza la operación completa sin dejar una ficha parcial

#### Scenario: Cargo de la medida sin titular
- **WHEN** un cargo responsable de una medida carece de titular vigente en una sociedad donde se aplica
- **THEN** Organización muestra una única vacante por cargo y sociedad aunque la medida cubra varios controles
- **AND** la vacante de esa sociedad desaparece al asignarle titular o vencer su último alcance, sin afectar a las demás sociedades

### Requirement: Ejecución respaldada por aplicación
Tayka GRC SHALL registrar por separado cada ejecución con fecha, resultado por paso, observación, autor y versión de evidencia aprobada, autorizada y vigente para la decisión y su sociedad. Se conservará el historial de cada período.

#### Scenario: Ejecución con observaciones
- **WHEN** quien puede actualizar el control registra todos los pasos y declara un paso incumplido
- **THEN** la prueba queda pendiente de revisión con resultado no conforme, evidencia y fecha de ejecución
- **AND** la prueba no modifica la implementación, la verificación, la madurez ni los puntajes de riesgo

#### Scenario: Respaldo o ejecución fuera de alcance
- **WHEN** falta algún paso, la fecha es futura o ajena al período, la evidencia es de otra sociedad, no corresponde al control, perdió vigencia o el actor carece de permiso vigente
- **THEN** se deniega el registro sin alterar el historial ni la fecha de revisión

### Requirement: Revisión independiente y próxima prueba
Tayka GRC SHALL separar la ejecución de la aprobación del registro. Una persona distinta con permiso de administración podrá aprobar o rechazar una ejecución pendiente, dejando constancia del motivo, identidad y fecha.

#### Scenario: Decisiones independientes
- **WHEN** se aprueba una ejecución respaldada y se conserva su resultado técnico
- **THEN** solo la aplicación correspondiente calcula su siguiente revisión desde la fecha de la última ejecución aprobada y la periodicidad de la medida
- **AND** se mantiene la fecha inicial del resto de las aplicaciones, incluso cuando comparten la misma medida

#### Scenario: Rechazo, doble revisión o cambio de permisos
- **WHEN** se rechaza una ejecución
- **THEN** se conserva su motivo, sin mover la próxima revisión y permitiendo registrar otra ejecución
- **AND** se impide la autorrevisión, una segunda resolución y la aprobación con evidencia o permisos vencidos
