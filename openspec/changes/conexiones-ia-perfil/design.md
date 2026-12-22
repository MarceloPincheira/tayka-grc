# Design

## Context

El perfil obtiene únicamente conexiones remotas. Asistencia local conoce las instalaciones vigentes y distingue si la aplicación completó el canje del consentimiento.

## Goals / Non-Goals

Mostrar las dos modalidades con los mismos criterios de vigencia en todas las pantallas. Se conservan los flujos de autorización, canje y revocación vigentes.

## Decisions

Compartir una consulta de sesiones locales del titular con la comprobación de LocalPolicy y el cálculo de `connected`. Proyectar en `localConnections` solo `id`, `client`, `destination`, `expires_at` y `connected` sin traer reglas administrativas, propuestas ni fragmentos. Mantener `connections` para remotas. Cada sección tiene su propia lista y aviso vacío.

## Risks / Trade-offs

Separar explícitamente los tipos evita confundir identificadores coincidentes al revocar. El estado refleja la última consulta y la emisión de la credencial, sin comprobar en tiempo real si la aplicación continúa abierta.
