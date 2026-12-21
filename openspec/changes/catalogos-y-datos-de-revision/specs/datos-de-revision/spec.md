## ADDED Requirements

### Requirement: Recorridos con datos sintéticos

Tayka GRC SHALL permitir cargar en local escenarios relacionados de los modelos de negocio con el oficial existente.

#### Scenario: Primera carga explícita

- **WHEN** se ejecuta la carga de revisión en la instalación local
- **THEN** aparecen sociedades, catálogos, asignaciones, inventario, controles, evidencia, riesgos, acciones, incidentes, auditorías, comité, terceros, comunicaciones, intercambio e indicadores con datos ficticios
- **AND** se conservan registros, credenciales, permisos y referencias ISO existentes

#### Scenario: Repetición o error

- **WHEN** se repite la operación o falla un módulo
- **THEN** no se duplican los registros ni se deja una carga parcial

#### Scenario: Entorno no autorizado

- **WHEN** la carga se invoca fuera del entorno local o de prueba
- **THEN** se rechaza antes de insertar registros
