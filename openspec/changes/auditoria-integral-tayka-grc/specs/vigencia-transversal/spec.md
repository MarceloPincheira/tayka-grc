# Spec Delta

## Purpose

Evita que una operación secundaria revele o modifique información fuera de la autorización vigente.

## ADDED Requirements

### Requirement: Lectura por objeto y contexto
El sistema SHALL aplicar tipo, empresa, registro, acción y vigencia en vistas derivadas, búsqueda y comunicaciones.

#### Scenario: Identificadores coincidentes
- **WHEN** un permiso identifica un activo cuyo número coincide con el de un servicio
- **THEN** el permiso de activo por sí solo no muestra el servicio.

#### Scenario: Baja o vencimiento
- **WHEN** vence la asignación que daba acceso a una pregunta o a su respaldo
- **THEN** el aviso, el detalle y la copia de la referencia dejan de revelar información restringida.

### Requirement: Revalidación al actuar
El sistema SHALL comprobar la autorización y conservar el historial al procesar una operación diferida o cambiar el responsable.

#### Scenario: Programador sin acceso
- **WHEN** se ejecuta una recurrencia creada por una persona sin permiso vigente
- **THEN** la operación no asigna trabajo en su nombre y permite revisar la programación.

#### Scenario: Suplencia pendiente
- **WHEN** la persona candidata deja de ser elegible antes de resolver
- **THEN** la resolución no concede privilegios indebidos.

### Requirement: Intercambio uniforme
El sistema SHALL aplicar las restricciones de la importación común a los archivos de benchmarks.

#### Scenario: Contenido no admitido
- **WHEN** el libro incluye fórmulas
- **THEN** se rechaza la entrada sin aplicar esas fórmulas ni publicar cambios parciales indebidos.
