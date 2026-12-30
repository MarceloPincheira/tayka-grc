## Purpose

Permitir interpretar las cifras del panel según el período y comprobar las fuentes con los permisos vigentes.

## ADDED Requirements

### Requirement: Consulta con fecha de referencia
El panel SHALL comparar los plazos internos y externos con la fecha Hasta o, en su ausencia, con hoy. El estado y el progreso que solo se conocen a fecha actual SHALL identificarse como tales.

#### Scenario: Último día en plazo
- **WHEN** se consulta una acción o compromiso abierto cuyo vencimiento coincide con el corte
- **THEN** permanece en plazo y solo figura vencido al avanzar el corte, sin incluir registros creados posteriormente al corte consultado

### Requirement: Origen de indicadores
Cada medición calculada SHALL ofrecer el detalle de sus incidentes o lecturas en el período y empresa de origen con permisos actuales comprobados por el servidor.

#### Scenario: Consulta de la fuente
- **WHEN** se abre el detalle de una medición automática
- **THEN** se identifican los registros que sustentan el cálculo y sus destinos autorizados, con tratamiento del resultado vacío y de posibles cambios desde la medición
- **AND** se deniegan datos de otras empresas, mediciones ajenas o fuentes sin autorización y se distingue la carga manual

#### Scenario: Dos lecturas del mismo documento
- **WHEN** hay dos lecturas de la misma versión en la misma fecha
- **THEN** el número de lectura permite identificar cada constancia en la versión autorizada y el detalle exige permiso de gestión documental de la empresa

### Requirement: Inicio y lenguaje del panel
El panel SHALL mostrar acciones útiles y estados comprensibles en español.

#### Scenario: Primera empresa
- **WHEN** todavía no hay empresas
- **THEN** se propone el alta según permisos y se ocultan acciones que necesitan registros del panel

#### Scenario: Resultado singular
- **WHEN** un contador del panel o de mediciones automáticas es uno, o un estado contiene una clave interna
- **THEN** se usa la unidad singular o la etiqueta en castellano según corresponda
