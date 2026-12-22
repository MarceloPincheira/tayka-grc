## Purpose

Identificar las conexiones de IA de la propia cuenta y gestionar cada una desde el lugar adecuado.

## ADDED Requirements

### Requirement: Conexiones locales y remotas en Mi perfil

Mi perfil SHALL separar las conexiones locales de las remotas y delimitar los avisos de ausencia a la sección correspondiente.

#### Scenario: Instalación local sin conexión remota

- **WHEN** el titular abre Conexiones de IA y solo tiene instalaciones locales
- **THEN** identifica cada instalación por aplicación, identificador, servidor, estado y vencimiento
- **AND** el aviso de ausencia se refiere exclusivamente a las conexiones remotas

#### Scenario: Gestión de cada tipo

- **WHEN** el titular consulta sus conexiones
- **THEN** puede acceder a Asistencia local para gestionar las locales y conserva la revocación remota con confirmación desde el perfil
- **AND** si no hay instalaciones locales, su propia sección lo indica sin ocultar las remotas

#### Scenario: Privacidad y coherencia del estado

- **WHEN** el servidor consulta las instalaciones de la cuenta
- **THEN** aplica la misma política que Asistencia local y excluye las ajenas, revocadas, vencidas o invalidadas
- **AND** distingue las autorizaciones pendientes de canje de las conexiones activas
- **AND** solo entrega al perfil el identificador, aplicación, servidor, vencimiento y el indicador booleano de canje de cada conexión local, sin secretos ni reglas administrativas
