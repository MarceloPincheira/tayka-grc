## Purpose

Permitir que las personas revisen altas y modificaciones sugeridas por un asistente y conserven el control sobre cada cambio del SGSI.

## ADDED Requirements

### Requirement: 2.6 Propuestas revisables de alta y modificación
Tayka GRC SHALL separar las propuestas del asistente de los registros de negocio. Cada propuesta identificará al titular, asistente, operación, ámbito, fuentes, campos afectados, valores actuales y sugeridos y datos pendientes. La persona autorizada podrá corregirla, descartarla o confirmar la versión revisada.

#### Scenario: Revisar un alta o una modificación
- **WHEN** el asistente propone crear un registro o cambiar uno existente
- **THEN** la persona puede contrastar cada valor con su fuente, corregir la propuesta y revisar las diferencias sin alterar el registro de negocio.

#### Scenario: Fuente insuficiente o propuesta descartada
- **WHEN** falta respaldo para un valor o la persona descarta la propuesta
- **THEN** el valor sin respaldo queda pendiente y ninguna propuesta descartada puede aplicarse.

#### Scenario: Cambio desde la revisión
- **WHEN** cambian la propuesta, el registro de destino o la fuente antes de ejecutar el cambio
- **THEN** se invalida la confirmación previa y se exige revisar las diferencias actualizadas.

### Requirement: 2.7 Escritura limitada y decisiones humanas
Tayka GRC SHALL mantener desactivada por defecto la escritura por MCP. Solo podrá ejecutar operaciones explícitamente habilitadas por la administración y el titular, tras confirmación humana del cambio exacto y nueva comprobación de permisos. Las decisiones críticas se reservan a personas autorizadas en los flujos de Tayka GRC.

#### Scenario: Aplicar una operación permitida
- **WHEN** el titular confirma una modificación habilitada por ambas partes y conserva permiso sobre la acción, empresa, alcance y recurso al ejecutarla
- **THEN** se aplican una sola vez los campos confirmados y queda constancia de la propuesta, la decisión y el resultado.

#### Scenario: Falta de habilitación o pérdida de permiso
- **WHEN** solo se habilitaron propuestas, falta una de las autorizaciones, se añaden campos sin confirmar o caduca el permiso antes de ejecutar un trabajo pendiente
- **THEN** se deniega la operación completa y se conserva el estado anterior.

#### Scenario: Decisión crítica solicitada por el asistente
- **WHEN** el asistente intenta aprobar una evidencia, aceptar formalmente un riesgo, verificar un control o acreditar cumplimiento, incluso mediante una modificación de estado
- **THEN** se rechaza la operación por MCP y se mantienen las reglas de autorización y revisión independiente del proceso humano.
