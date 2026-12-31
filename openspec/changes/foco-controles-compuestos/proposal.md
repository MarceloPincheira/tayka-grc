## Why

Al enfocar la búsqueda de un selector, un rectángulo interior separa el texto de la lupa. Otros controles combinan el indicador global y el propio. La referencia visual del teclado debe coincidir con la superficie que se está usando.

## What Changes

- Dar un único indicador perceptible al área de escritura, incluidos los iconos que forman parte de ella.
- Mantener distinguibles las acciones internas, la opción activa, los errores y el foco en alto contraste y colores forzados.

## Capabilities

### New Capabilities

- `foco-controles-compuestos` — foco coherente en los buscadores, campos y editores compartidos de Tayka GRC.

### Modified Capabilities

Ninguna.

## Impact

Estilos y componentes compartidos de Vue y Tailwind, formularios, guía y pruebas de navegador. Se conservan el flujo de teclado, la validación y los datos.

Se incluyen los defectos visuales detectados al revisar la tabla de Controles y las marcas de selección de las matrices.
