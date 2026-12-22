# Spec Delta

## Purpose

La persona que opera la instalación puede cotejar su inventario documental antes de habilitar una restauración o una migración.

## ADDED Requirements

### Requirement: Referencia documental independiente
La consola SHALL generar o contrastar una referencia reproducible de los originales y ejemplares emitidos de todas las versiones de la instalación, sin modificar objetos, registros, avisos ni bitácoras.

#### Scenario: Corte verificable
- **WHEN** se solicita el manifiesto y todos los originales y emisiones están íntegros
- **THEN** se comprueban los bytes recuperados y la relación entre la emisión y su fuente, y se entrega una referencia ordenada que distingue fichas, versiones, estado, tamaños, huellas e identificadores y formatos de emisión.
- **AND** se vinculan los metadatos y diseños de la versión mediante huella sin revelar nombres, contenido, rutas privadas ni credenciales.

#### Scenario: Inconsistencia interna
- **WHEN** hay versiones pendientes o dañadas, falta un objeto, el descifrado falla, el diseño está dañado o una emisión no corresponde a su fuente
- **THEN** se rechaza el corte sin presentar una referencia válida, indicando el tipo e identificador afectados cuando sea posible.

#### Scenario: Verificación estricta
- **WHEN** se solicita el cotejo con un manifiesto custodiado fuera del sistema
- **THEN** solo se informa coincidencia tras comprobar de nuevo los originales y las emisiones y confirmar la igualdad exacta de la referencia.
- **AND** una referencia truncada, una incorporación, una retirada o una sustitución incluso acompañada de su nueva huella en base de datos produce un error.
