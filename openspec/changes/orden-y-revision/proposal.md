## Why

Al reducir el listado de escenarios se pierde la posición de lectura y faltan opciones de orden en cabeceras. También hay indicios de redondeos incorrectos y pérdida de contexto al navegar.

## What Changes

- Permitir ordenar cada columna de las tablas interactivas y listas con cabecera.
- Conservar la posición al cambiar el estado de evaluación y revisar la navegación por filtros y ciclos.
- Comprobar los cálculos de indicadores y agregados y recorrer las páginas en escritorio y móvil para detectar errores de carga, consola y presentación.

## Capabilities

### New Capabilities

- `consulta-tabular` para el orden y los filtros de los listados.
- `revision-de-vistas` para verificar navegación y cifras visibles.

### Modified Capabilities

Sin cambios de permisos, reglas de evaluación ni modelos de datos.

## Impact

Afecta componentes de diseño, páginas Vue, documentación y pruebas de interfaz y aceptación. El orden de consulta se aplica a los registros autorizados disponibles.
