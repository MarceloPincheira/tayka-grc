# Proposal

## Why

Mi perfil muestra un aviso de ausencia de conexiones incluso cuando la cuenta ya tiene una instalación local autorizada. La persona necesita reconocer cada conexión y saber dónde gestionarla.

## What Changes

Distinguir conexiones locales y remotas, cada una con su propio estado vacío. Mostrar las instalaciones locales con su estado de autorización y vigencia, enlazar su gestión a Asistencia local y mantener la revocación remota desde Mi perfil.

## Capabilities

### New Capabilities

- `mcp-local` permite al titular consultar sus conexiones locales en el perfil junto a las remotas.

### Modified Capabilities

Sin cambios en las condiciones de autorización o revocación.

## Impact

Consultas de perfil y asistencia, propiedades de Inertia, sección de conexiones del perfil, documentación y pruebas. Se conserva el esquema de datos.
