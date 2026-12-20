# Spec Delta

## Purpose

Permite distinguir lo comprobado en cada función de lo pendiente de aceptación, provisión o decisión.

## ADDED Requirements

### Requirement: Trazabilidad por función
El sistema SHALL ofrecer un índice reproducible del alcance 01 a 28 con evidencia, resultados y límites de cada revisión.

#### Scenario: Revisión del alcance
- **WHEN** el equipo revisa una función numerada
- **THEN** encuentra su criterio, flujo, prueba identificable y cualquier restricción o brecha documentada.

#### Scenario: Evidencia incompleta
- **WHEN** falta un recorrido real o una dependencia externa
- **THEN** la revisión identifica el límite sin declarar aceptación productiva.

### Requirement: Cifras explicables
El sistema SHALL delimitar el panel según el acceso vigente del actor y permitir comprobar el origen de sus cifras.

#### Scenario: Comparación de empresas
- **WHEN** un usuario con alcance restringido abre el panel en un grupo con varias empresas
- **THEN** los indicadores y su desglose corresponden al conjunto autorizado.
