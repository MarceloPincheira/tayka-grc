## Why

Una carpeta de Cumplimiento con 67 clases al mismo nivel dificulta encontrar el controlador, la entrada y las reglas de una operación. La arquitectura de Tayka GRC ya define las responsabilidades de cada pieza.

## What Changes

Ordenar el código PHP primero por capacidad y después por responsabilidad. Actualizar consumidores y referencias documentales. Añadir pruebas de ubicación, carga de clases y compatibilidad de las operaciones preexistentes.

## Capabilities

### New Capabilities

- `organizacion-modular` define la estructura interna y los contratos que debe conservar al cambiar de ubicación una clase.

## Impact

Afecta al código PHP, arranque, rutas, pruebas, carga de ejemplos y referencias de mantenimiento. Se mantienen los datos, los permisos, las URL, los nombres de los comandos y las vistas.
