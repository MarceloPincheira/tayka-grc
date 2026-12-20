# Spec Delta

## Purpose

Permitir intercambios Excel configurables y revisables, preservando permisos, historia e integridad de datos.

## ADDED Requirements

### Requirement: Plantillas por empresa
El sistema SHALL permitir guardar el mapeo de columnas de cada empresa a campos del GRC y conservar nombres y orden al exportar la matriz.

#### Scenario: Exportación con plantilla
- **WHEN** se exporta la matriz usando una plantilla guardada
- **THEN** se respetan sus nombres y orden de columnas y los límites de acceso del usuario.

### Requirement: Detección de coincidencias
El sistema SHALL agrupar filas con el mismo identificador corporativo de acción y conservar sus vínculos; coincidencias solo por código local o descripción SHALL requerir confirmación.

#### Scenario: Código local coincidente
- **WHEN** dos filas coinciden únicamente por código local
- **THEN** el usuario confirma si corresponden a una misma acción antes de agruparlas.

### Requirement: Vista previa y carga parcial
El sistema SHALL mostrar diferencias y errores antes de cargar, permitir corregir registros o filas seleccionadas, revalidarlos e importar los válidos por partes.

#### Scenario: Filas inválidas
- **WHEN** una importación contiene filas válidas y rechazadas
- **THEN** se pueden importar las válidas y descargar las rechazadas en Excel con el motivo para corregirlas y recargarlas.

#### Scenario: Corrección de varias filas
- **WHEN** el usuario selecciona varias filas y aplica la misma corrección
- **THEN** se actualizan las filas seleccionadas y se pueden volver a validar antes de importarlas.

### Requirement: Actualización y reversión protegida
El sistema SHALL mostrar el antes y después de una carga incremental, permitir elegir cambios y conservar registros ausentes del archivo.

#### Scenario: Reversión tras una edición posterior
- **WHEN** se revierte una carga después de que un registro importado haya sido editado
- **THEN** se protegen las ediciones posteriores y la reversión queda registrada en la bitácora.
