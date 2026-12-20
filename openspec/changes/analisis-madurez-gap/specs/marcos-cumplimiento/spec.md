## ADDED Requirements

### Requirement: Evaluación detallada de madurez
El sistema SHALL admitir un nivel actual (As-Is), un nivel proyectado (To-Be) y un objetivo final, enteros de 0 a 5 y justificados por separado en la misma evaluación.

#### Scenario: Justificar cada nivel
- **WHEN** se elige análisis detallado para un control aplicable
- **THEN** se muestra una escala con criterios desde Incompleto hasta Innovador, se piden los tres niveles y sus motivos y se exige una evidencia aprobada, vigente y autorizada.
- **AND** se conservan cargo, medida, versión documental, autoría, fecha y alcance. La proyección puede diferir de la meta. Queda visible en el detalle y el historial y se recupera al reevaluar.

#### Scenario: Compatibilidad
- **WHEN** se consulta un registro sin proyección o se guarda una evaluación simple
- **THEN** no se infiere un To-Be. Se conservan las evaluaciones de dos niveles y los registros de implementación sin madurez. Se rechazan análisis detallados parciales incluso con nivel cero.

### Requirement: Comparar brechas de madurez
El sistema SHALL comparar los niveles de las decisiones aplicables a la fecha y filtros seleccionados, con tabla, radar, extremos y promedios por tema.

#### Scenario: Interpretar los resultados
- **WHEN** se comparan controles evaluados
- **THEN** la brecha es objetivo menos actual. Se distinguen máximos y mínimos con todos los empates, la brecha uniforme, cero y los resultados superiores a la meta sin confundirlos con pendientes.
- **AND** los promedios incluyen únicamente valores observados de cada serie y distinguen proyecciones ausentes. Las decisiones sin calificación se presentan aparte y permiten abrir el control.

#### Scenario: Elegir el conjunto analizado
- **WHEN** se limita el análisis a un tema o a una selección de controles del alcance
- **THEN** tabla, gráfico, conteos y promedios se actualizan juntos y cada fila lleva a la decisión precisa. La cantidad de controles y mejoras es libre.
