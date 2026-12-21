## Why

Adelantar la consulta de información de la función 29. Las personas necesitan consultar sus controles, riesgos y documentación desde ChatGPT o Claude sin compartir contraseñas, duplicar roles ni conceder permisos al proveedor.

## What Changes

- Servir un único endpoint MCP remoto con acceso OAuth delegado por persona y cliente. El administrador activa la integración y elige las categorías permitidas.
- Pedir consentimiento en Tayka GRC tras autenticar al titular con segundo factor. Ofrecer consulta y revocación de las conexiones propias.
- Exponer consultas paginadas y auditadas con los permisos vigentes y datos mínimos. Mantener fuera de alcance las modificaciones de negocio, archivos, contenido de evidencias y decisiones automáticas.

## Capabilities

### New Capabilities

- `consultas-mcp` para el acceso externo delegado, la lectura autorizada y la trazabilidad.

### Modified Capabilities

Se conservan las políticas de los módulos, los flujos ordinarios y las 28 capacidades originales.

## Impact

Identidad, Fortify, Laravel Passport, Laravel MCP, Mi perfil, bitácora y consultas de dominio. Requiere migraciones, claves locales de Passport y alta de clientes con retornos exactos. Cada entorno decide si activa el acceso remoto.
