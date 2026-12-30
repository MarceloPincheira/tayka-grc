## ADDED Requirements

### Requirement: Conexión privada desde ChatGPT y Codex
Tayka GRC SHALL permitir configurar el servidor MCP por stdio desde ChatGPT Desktop y Codex CLI con paquetes y autorizaciones diferenciados, sin clave de inferencia ni exposición pública de la aplicación.

#### Scenario: Configuración de escritorio
- **WHEN** la persona elige ChatGPT Desktop
- **THEN** obtiene un ZIP sin secretos que verifica el destino y muestra el comando y los argumentos para Configuración → Servidores MCP → STDIO, con ruta absoluta y autorización personal desde el navegador en la primera consulta.

#### Scenario: Configuración por CLI
- **WHEN** la persona elige Codex CLI
- **THEN** obtiene un ZIP que permite verificar el servidor sin instalar y registrar el proceso por argumentos separados con codex mcp add tras validar el destino y autorizar el acceso. Se advierte que ambos clientes pueden compartir configuración en el mismo equipo.

#### Scenario: Aislamiento y revocación
- **WHEN** el oficial habilita operaciones y clasificaciones, el titular consiente con doble factor o revoca una instalación
- **THEN** se comprueba el cliente elegido en cada paso, se conserva el alcance de cada sesión sin heredar permisos de otra y se registra la operación. Se rechazan clientes desconocidos y se conservan ambos paquetes de Claude.

### Requirement: Orientación para ChatGPT web
La pantalla SHALL distinguir el acceso local del servidor remoto de solo lectura con OAuth.

#### Scenario: Instalación local o sin autorización remota
- **WHEN** el destino no tiene HTTPS público adecuado, el proveedor está deshabilitado, el titular no es elegible o falta un cliente registrado
- **THEN** se explican los requisitos y la alternativa de escritorio sin ofrecer localhost como URL web ni exponer credenciales.

#### Scenario: Servicio remoto configurado
- **WHEN** un titular elegible dispone de proveedor habilitado y cliente OAuth de ChatGPT configurado sobre un origen HTTPS apto
- **THEN** se muestra la URL del recurso MCP para copiar, la configuración OAuth, el alcance de consulta y el acceso a revocación, indicando que la conectividad y la disponibilidad dependen del entorno.
