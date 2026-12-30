# Claridad de la asistencia local

## Why

Tras conectar una aplicación, los campos de envío parecen obligatorios y las reglas de administración se confunden con las conexiones de la cuenta. Quien llega por primera vez necesita saber si ya puede utilizar su aplicación y qué datos se compartirán.

## What Changes

- Distinguir las conexiones activas de las que esperan al conector y orientar su uso desde cada aplicación.
- Separar el envío opcional de fragmentos y explicar qué identificador requiere cada fuente y cuándo se autoriza la entrega.
- Aclarar el alcance de las reglas por cuenta y aplicación para administradores.

## Capabilities

### New Capabilities

- `mcp-local` — Consulta guiada de conexiones y preparación explícita del envío de fragmentos.

### Modified Capabilities

Ninguna publicada en el catálogo principal.

## Impact

Vista de asistencia local, ayudas de interfaz, guía de uso y pruebas Vitest y Playwright. Se usa el indicador `connected` que aporta la consulta de sesiones. Se mantienen los permisos del servidor, los conectores y los datos existentes.
