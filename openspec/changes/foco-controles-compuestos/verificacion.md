# Verificación de foco y estados de Tayka GRC

## TDD

En el entorno aislado, antes del cambio se vio el rectángulo interior de la búsqueda de País en los dos tamaños. Los casos nuevos fallaron al medir el indicador, el foco del editor y la cabecera, la validación del campo, el marco de la matriz y el porcentaje. Se acotó la búsqueda de la opción al desplegable visible y se confirmó el fallo de la cabecera antes de modificar sus estilos.

Tras corregir los componentes se compararon las capturas del desplegable de Controles en 1280 y 390 píxeles. Los diez casos de foco pasaron en escritorio y móvil y también se verificaron las celdas de la tabla consolidada en el entorno de ejemplos.

## Regresiones y entorno

- 13 recorridos de foco y cobertura pasaron con los ejemplos de interfaz. La prueba de consolidación exclusiva de escritorio se omite por diseño en el proyecto móvil, que cuenta con otro recorrido para las fichas pequeñas.
- Pasaron 90 recorridos de accesibilidad, selectores, guía, controles y búsqueda. Otros 17 pasaron en una base nueva sin ejemplos de interfaz, incluidos los diez de foco, apariencia, edición y capacitación.
- Chromium, Firefox y WebKit mostraron la señal de búsqueda sin el marco interior. Se comprobaron el tema claro con ratón y el oscuro con tacto emulado, contraste alto y texto ampliado. Se verificaron la búsqueda sin tildes y la selección.
- Pasaron 447 pruebas unitarias, la comprobación de tipos y la compilación. Se comprobó que las dos vías de acceso al entorno local sirven la versión actualizada.

## Seguridad y límites

La revisión de OWASP A01 y A03, MITRE ATT&CK T1059.007 y CIS Control 16 se acota a presentación y regresión. Se conservan los controles y eventos de Vue, el escape de texto y las políticas del servidor. No hay nuevos datos persistentes, rutas ni inserciones de HTML. Se verificaron las cadenas de eventos de las dos bases efímeras con sus comprobantes de inicio. Pendiente la evaluación con tecnologías de asistencia físicas y la revisión integral de seguridad.
