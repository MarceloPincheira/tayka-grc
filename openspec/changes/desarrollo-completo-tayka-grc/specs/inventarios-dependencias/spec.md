# Spec Delta

## Purpose

Conservar inventarios comunes y sus relaciones por entidad para identificar responsables, servicios e impactos.

## ADDED Requirements

### Requirement: Inventario de activos
El sistema SHALL distinguir activos de información y sistemas que los procesan, y registrar propietario, custodio, sensibilidad, criticidad y servicios relacionados.

#### Scenario: Relación entre información y sistema
- **WHEN** se consulta un activo de información
- **THEN** se pueden identificar los sistemas y servicios relacionados y sus responsables.

### Requirement: Proveedores y contratos
El sistema SHALL mantener fichas comunes de proveedores y relaciones por empresa con servicio, responsable, vigencia, criticidad, evidencias y resultados de evaluación.

#### Scenario: Contrato por filial
- **WHEN** termina un contrato de proveedor en una filial
- **THEN** se conserva su historial y no se termina por ello el contrato vigente de otra filial.

#### Scenario: Evaluaciones por empresa
- **WHEN** dos filiales evalúan a un proveedor común
- **THEN** cada relación conserva su propio resultado, responsable y vigencia sin alterar los de la otra filial.

### Requirement: Clientes e integraciones
El sistema SHALL relacionar clientes con entidad, servicio, API y entorno y registrar los datos y operaciones expuestos y permisos por integración.

#### Scenario: Evaluación de una integración
- **WHEN** se consulta una integración de cliente
- **THEN** se muestran sus permisos, datos y operaciones expuestos para el entorno correspondiente.

### Requirement: Recorrido de dependencias
El sistema SHALL permitir recorrer relaciones entre procesos, clientes, servicios, activos y proveedores para identificar los impactos y su causa.

#### Scenario: Impacto de un proveedor
- **WHEN** se examina la dependencia de un proveedor
- **THEN** se pueden seguir las relaciones hacia los servicios y procesos afectados y conocer el motivo de cada vínculo.
