## Context

La aplicación de escritorio y la CLI admiten MCP local y comparten configuración del mismo host según la [guía de MCP de OpenAI](https://developers.openai.com/codex/mcp/). ChatGPT web necesita su propia conexión.

## Decisions

- Usar identificadores locales chatgpt y codex, acceso al llavero por origen y cliente, permisos y consentimiento existentes. El titular elige un solo método de alta por host. Los paquetes se generan sin claves, tokens ni direcciones específicas de la instalación.
- El navegador web utiliza exclusivamente el recurso remoto existente de consultas OAuth. Mostrar su configuración solo a titulares elegibles. La red y el acceso a las funciones del proveedor deben verificarse en el entorno de destino. No iniciar túneles ni compartir credenciales locales.
- OWASP A01 y A07, MITRE T1078 y CIS 6, 8 y 16 orientan las verificaciones de permisos, revocación, registro y aislamiento de credenciales.

## Risks / Trade-offs

Los clientes externos y las políticas del espacio pueden variar. Se comprueba el contrato local sin enviar documentos a proveedores ni activar instalaciones personales. La conexión real con cuentas externas requiere consentimiento del titular.
