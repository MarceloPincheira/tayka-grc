## ADDED Requirements

### Requirement: Indicadores con fuentes del SGSI
El sistema SHALL ofrecer métricas del catálogo en el alta y edición de indicadores junto con la medición manual.

#### Scenario: Medición calculada por período
- **WHEN** el gestor elige una métrica y solicita el cálculo para un período válido
- **THEN** el servidor calcula el valor con los registros de la empresa y conserva el inicio, el cierre y la fuente junto con el valor
- **AND** la interfaz muestra el período de los resultados y diferencia una medición de cero de la ausencia de mediciones

#### Scenario: Protección de las series y sus fuentes
- **WHEN** se solicita un cálculo sin permisos de la empresa en la fuente, se envía un valor externo o se intenta cambiar la fuente con mediciones guardadas
- **THEN** el servidor rechaza la operación

### Requirement: Seguimiento enfocado de indicadores
El sistema SHALL mostrar los indicadores al abrir su destino y permitir filtrar por método de medición y detectar pendientes de medición.

#### Scenario: Indicador histórico
- **WHEN** se consulta un indicador manual creado antes del catálogo
- **THEN** conserva su historial y permite registrar una nueva medición manual según la autorización vigente
