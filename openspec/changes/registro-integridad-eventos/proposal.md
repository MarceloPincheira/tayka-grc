# Proposal

## Why

La bitácora funcional actual conserva las operaciones que llaman a Audit y sus parámetros seleccionados. Faltan una visión correlacionada de accesos y cambios, una señal de escrituras fuera de la aplicación y una comprobación independiente para investigar la integridad.

## What Changes

- Registrar el resultado de solicitudes y las mutaciones confirmadas sobre el SGSI con contexto técnico, actor autenticado y referencia común. Identificar campos y transiciones sin copiar contenidos privados.
- Detectar denegaciones, cambios de privilegios, escrituras sin contexto y alteraciones de la bitácora. Aislar la consulta de eventos del sistema y el detalle de los cambios según los permisos de cada cuenta.
- Impedir la edición ordinaria del registro, comprobar su continuidad y permitir guardar un comprobante fuera de la base. Validar con cuentas de todos los perfiles y una modificación controlada en una base aislada.

## Capabilities

### New Capabilities

- `trazabilidad-de-eventos` registra, consulta y verifica evidencia de cambios y accesos al sistema.

### Modified Capabilities

Ninguna especificación publicada cambia. La bitácora de negocio se conserva junto con el registro técnico.

## Impact

Alcanza PostgreSQL, Laravel, el panel de bitácora, la operación de respaldos y las pruebas de aceptación y navegador. El registro comienza al instalar la migración. No reconstruye eventos históricos ni acredita por sí solo la identidad física de quien operó una cuenta.
