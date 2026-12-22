## ADDED Requirements

### Requirement: Instrucciones de alta local por aplicación

Asistencia local SHALL presentar una guía a la vez, con pasos específicos para cada aplicación y una comprobación que evite enviar fragmentos o datos del negocio.

#### Scenario: ChatGPT Desktop

- **WHEN** la persona elige ChatGPT Desktop
- **THEN** se distingue la comprobación del origen con el ZIP del registro por STDIO, se detallan el nombre, la ruta de Node, los tres argumentos en orden, los campos vacíos y el guardado, y se evita duplicar una configuración compartida con Codex
- **AND** tras verificar el origen, la salida de la terminal da las rutas reales y explica cómo autorizar, comprobar y reintentar

#### Scenario: Claude Desktop

- **WHEN** la persona elige Claude Desktop
- **THEN** se muestra el paquete MCPB, el campo de servidor con el destino de la instalación, el modo de activación y la comprobación de las herramientas sin comandos de terminal

#### Scenario: Aplicaciones de terminal

- **WHEN** la persona elige Codex CLI o Claude Code
- **THEN** se identifica su ZIP y la carpeta, los requisitos de Node y del cliente, cómo verificar el origen con --check, qué instala el comando, la autorización y la comprobación específica del registro y las herramientas

#### Scenario: Autorización pendiente o caducada

- **WHEN** el conector solicita acceso personal
- **THEN** se pide iniciar una solicitud a la vez, revisar destino, aplicación y permisos, mantener abierto el proceso hasta terminar el canje en cinco minutos y comprobar el estado en Mis conexiones
- **AND** se indica cómo reintentar sin duplicar el registro, sin claves de API ni cambios administrativos y con el acceso web separado
