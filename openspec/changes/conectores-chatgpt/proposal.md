## Why

La pantalla de asistencia solo muestra los dos clientes de Claude. Las personas que trabajan desde ChatGPT necesitan distinguir la aplicación de escritorio, Codex CLI y la web para elegir una conexión compatible con su red y su cuenta.

## What Changes

- Incorporar dos opciones locales de instalación y consentimiento, ChatGPT Desktop y Codex CLI.
- Guiar el alta web mediante el MCP remoto de consultas ya existente y mostrar su disponibilidad real sin publicar la aplicación.

## Capabilities

### New Capabilities
- Ninguna.

### Modified Capabilities
- `mcp-local` amplía los clientes locales y orienta al titular sobre ChatGPT web.

## Impact

Paquetes Node, validación en Laravel, pantalla de asistencia, ayuda y pruebas. Se conserva el contrato de Claude y del servicio remoto.
