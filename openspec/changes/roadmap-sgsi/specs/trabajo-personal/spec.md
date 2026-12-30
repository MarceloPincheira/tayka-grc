# Spec Delta

## Purpose

Hacer visible el trabajo asignado, sus vencimientos y las decisiones pendientes con independencia de la lectura de avisos.

## ADDED Requirements

### Requirement: 1.1 Mi trabajo

Tayka GRC SHALL mostrar en el inicio un acceso a las tareas, aprobaciones, lecturas y solicitudes de evidencia abiertas del actor por orden de vencimiento, con origen y fecha o indicación de que no hay plazo.

#### Scenario: Aviso leído
- **WHEN** se lee un aviso de una tarea abierta
- **THEN** la tarea sigue en Mi trabajo hasta resolverla, con enlace al registro correcto y sin duplicarla por cada aviso.

#### Scenario: Reasignación o revocación
- **WHEN** una tarea cambia de responsable o el actor pierde acceso
- **THEN** el registro desaparece al actualizar, incluidos sus datos y su contribución a los totales.

#### Scenario: Plazos de revisión y de prórroga
- **WHEN** se entrega una evidencia o alguien solicita una prórroga
- **THEN** la decisión aparece solo para quien puede resolverla y no hereda el vencimiento de entrega ni la fecha propuesta. Una persona impedida de aprobar su solicitud no recibe esa decisión.

#### Scenario: Inconsistencia entre empresas
- **WHEN** una solicitud y su alcance o la versión en revisión pertenecen a empresas distintas
- **THEN** se excluyen las tareas inconsistentes sin mostrar el título ni el enlace.

#### Scenario: Regreso a la biblioteca
- **WHEN** se abre una aprobación documental desde Mi trabajo y se cierra la ficha
- **THEN** se conserva la biblioteca sin reabrir el documento al recargar.

### Requirement: 1.2 Panel por perfil

Tayka GRC SHALL priorizar brechas para el OSI, tendencias para dirección, entregas para responsables y revisiones para auditores respetando las atribuciones vigentes.

#### Scenario: Perfiles compatibles
- **WHEN** una persona está autorizada para dos vistas
- **THEN** puede alternar entre ellas conservando los filtros compatibles.

#### Scenario: Perfil sin alcance
- **WHEN** un actor solicita una perspectiva ajena
- **THEN** no obtiene registros, totales ni opciones adicionales.

### Requirement: 1.3 Calendario personal

Tayka GRC SHALL presentar los plazos de Mi trabajo por mes, semana y agenda con navegación temporal y regreso al día actual.

#### Scenario: Cambio de período
- **WHEN** se navega entre meses o semanas
- **THEN** los plazos del primer y último día se ubican una sola vez por fecha de negocio y mantienen su enlace de origen.

#### Scenario: Pendientes sin plazo
- **WHEN** hay entregas sin fecha
- **THEN** la agenda las distingue y no inventa vencimientos ni las cuenta como atrasadas.
