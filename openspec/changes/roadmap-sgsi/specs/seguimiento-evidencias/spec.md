# Spec Delta

## Purpose

Explicar la verificación de controles y riesgos e impedir que un filtro distorsione el avance de las solicitudes de un lote.

## ADDED Requirements

### Requirement: 1.14 Avance del lote

Tayka GRC SHALL conservar el total y el número aprobado de todas las solicitudes autorizadas del lote al filtrar y distinguir las coincidencias visibles. El lote corporativo reúne las sociedades visibles de la misma serie, inicio del período y cargo.

#### Scenario: Pendientes del lote
- **WHEN** se filtran las dos pendientes de un lote de diez con ocho aprobadas
- **THEN** se ven dos filas y el avance permanece en ocho de diez, incluso al reducir la búsqueda a una sola fila.

#### Scenario: Alcance limitado
- **WHEN** existen otras solicitudes del lote que el actor no puede ver
- **THEN** ningún total o porcentaje incluye filas ajenas.

### Requirement: 1.15 Solicitudes existentes de un control

Tayka GRC SHALL mostrar desde la ficha del control las solicitudes autorizadas abiertas, observadas o en revisión de la decisión seleccionada con su estado y enlace directo antes de ofrecer crear otra.

#### Scenario: Seguimiento
- **WHEN** hay una o más solicitudes pendientes para la decisión
- **THEN** se puede revisar cada una y quien tiene permiso puede crear otra explícitamente sin perder el acceso anterior.

#### Scenario: Separación entre decisiones
- **WHEN** el mismo control también se aplica en otra sociedad, otro período o hay solicitudes sin permiso
- **THEN** no se mezclan sus solicitudes ni se revelan títulos, identificadores o estados restringidos.

### Requirement: 1.16 Motivo de verificación pendiente

Tayka GRC SHALL explicar desde el riesgo qué controles autorizados carecen de respaldo vigente y ofrecer el acceso al detalle correspondiente.

#### Scenario: Brecha vigente
- **WHEN** una verificación pendiente afecta al riesgo
- **THEN** se identifican los controles visibles que la originan sin confundirlos con controles ya verificados.

#### Scenario: Acceso incompleto
- **WHEN** hay una brecha real y el actor ve el riesgo pero no todos los controles afectados
- **THEN** el estado sigue pendiente y se señala el alcance parcial sin revelar controles restringidos.

#### Scenario: Respaldo vigente
- **WHEN** el riesgo dispone de respaldo suficiente y una parte del detalle está restringida
- **THEN** la visibilidad reducida no cambia la verificación ni crea una brecha.
