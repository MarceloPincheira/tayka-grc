# Proposal

## Why

Una migración local debe poder contrastarse con una referencia conservada por separado. La verificación de cada objeto con los datos de la propia instalación no basta si ambos cambian a la vez.

## What Changes

- Generar y contrastar un manifiesto de los originales y las emisiones desde consola sin alterar registros.
- Documentar la revisión de origen, la firma y custodia externas y la comprobación tras la restauración.

## Capabilities

### New Capabilities

- `custodia-documental` permite verificar una copia contra un corte documental de referencia.

### Modified Capabilities

## Impact

Consola operativa, servicios de integridad, pruebas aisladas y guía del operador. No se añaden permisos web ni se envían datos a terceros.
