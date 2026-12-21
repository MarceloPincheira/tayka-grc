## ADDED Requirements

### Requirement: Lectura en contexto de versiones documentales

Tayka GRC SHALL mostrar cada versión Markdown autorizada con su formato y tablas sin iniciar descargas ni confirmar su lectura.

#### Scenario: Lectura desde la biblioteca
- **WHEN** se solicita leer un documento desde el listado, el historial o Mis lecturas
- **THEN** se distingue la versión vigente del último borrador y se muestra la solicitada con título y número
- **AND** la descarga y la exportación de Markdown requieren acciones independientes

#### Scenario: Referencias entre módulos
- **WHEN** se consulta el original de una edición o una versión vinculada en controles, contratos o debida diligencia
- **THEN** se abre el lector para la versión autorizada aunque exista una posterior
- **AND** cerrar el lector devuelve al registro sin perder cambios, filtros ni selección

#### Scenario: Compatibilidad y errores
- **WHEN** la versión de biblioteca contiene texto plano UTF-8 de hasta 256 KiB
- **THEN** se puede consultar como texto literal sin modificar el original
- **AND** los adjuntos binarios conservan la descarga y una lectura fallida permite reintentar sin mostrar datos previos

#### Scenario: Acceso e integridad
- **WHEN** se solicita el contenido de una versión
- **THEN** se controla la autorización antes y después de la lectura verificada del archivo, se impide la exposición de versiones dañadas o sin acceso y se registra la consulta separada de la descarga
- **AND** el texto se entrega sin caché y se presenta sin ejecutar HTML ni cargar recursos externos

#### Scenario: Alertas ante denegaciones
- **WHEN** se rechaza el acceso a una vista por falta de permisos
- **THEN** el rechazo cuenta para el mismo umbral de alerta que una descarga denegada y el aviso no revela el documento
