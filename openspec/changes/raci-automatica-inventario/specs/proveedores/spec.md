## Purpose

Registrar dos cargos corporativos propios de cada proveedor y mantenerlos independientes del responsable de cada servicio o contrato.

## ADDED Requirements

### Requirement: Propiedad y custodia del proveedor
El sistema SHALL permitir seleccionar, sustituir y retirar propietario y custodio desde el alta y la edición de la ficha de proveedor. Ambos serán cargos opcionales e independientes.

#### Scenario: Fichas nuevas o anteriores sin asignación
- **WHEN** se migra un proveedor anterior o se guarda uno sin uno o ambos cargos, incluso sin catálogo de cargos
- **THEN** el proveedor sigue disponible, las asignaciones ausentes quedan vacías y se puede completar su ficha después

#### Scenario: Consulta y cambios
- **WHEN** una persona autorizada guarda uno o ambos cargos, los cambia o los quita
- **THEN** la consulta de proveedores, la búsqueda por cargo, el detalle y la matriz reflejan el estado guardado
- **AND** un campo omitido en una edición conserva su valor y un valor vacío explícito retira la asignación

#### Scenario: Vacantes corporativas
- **WHEN** el cargo asignado al proveedor carece de titular activo en el grupo
- **THEN** se refleja entre las vacantes corporativas sin inferir una empresa por sus servicios

### Requirement: Control de cambios de cargos
El sistema SHALL usar los permisos corporativos de creación y edición, validar cada cargo, controlar la revisión y registrar los cambios junto con la ficha.

#### Scenario: Operaciones rechazadas
- **WHEN** se intenta guardar sin permiso, con un cargo inexistente o con una revisión desactualizada
- **THEN** se rechaza la operación sin cambiar el proveedor ni los responsables de sus servicios y contratos

#### Scenario: Edición autorizada
- **WHEN** se actualizan los cargos de la ficha con una revisión vigente
- **THEN** queda evidencia del cambio anterior y posterior, y los servicios y contratos conservan su responsable

#### Scenario: Reconstrucción de un cambio de custodia
- **WHEN** se registra un cambio de custodio en un proveedor con la bitácora de eventos habilitada
- **THEN** el evento permite verificar los identificadores anteriores y posteriores de ambos cargos modificados sin exponer texto libre
