## Context

El inventario funcional conserva los identificadores 01 a 29. El 11 está retirado. La navegación incluye además ampliaciones y operaciones transversales.

## Goals / Non-Goals

Ofrecer instrucciones por tarea, con el acceso requerido, el lugar donde empezar, acciones concretas y un resultado comprobable. La instalación y la referencia técnica se mantienen en sus guías.

## Decisions

Usar Markdown con enlaces relativos, un índice por tarea y función y capítulos por área. Ofrecer una edición para leer sin conexión y diagramas locales con texto equivalente. Reutilizar capturas de la revisión aislada con ejemplos ficticios.

## Risks / Trade-offs

Los permisos y la vigencia alteran las opciones visibles. Contrastar las etiquetas con las páginas y sus recorridos. Revisar rutas, imágenes, numeración, información sensible y navegación antes de publicar. Las capturas deben renovarse cuando cambien los formularios.

## Verification

Se cotejaron el alcance funcional, la arquitectura, la navegación, las pantallas y las guías de los módulos. Antes de redactar se comprobó que faltaban el índice, los capítulos, las imágenes, los diagramas y la edición local. La comprobación final encontró los 29 identificadores, con el 11 retirado, y validó 234 enlaces y recursos relativos entre el README del proyecto y el manual.

- Los 11 capítulos y el índice incluyen 97 apartados. Se revisaron los 4 diagramas, las descripciones alternativas y las 36 capturas. Cada PNG coincide con un original de las pruebas de interfaz en un entorno aislado. El README utiliza tres de esas imágenes.
- Se abrió el HTML local con la red desactivada en Chromium con Playwright. Se recorrieron los capítulos a 320, 390, 940 y 1366 píxeles. Se probaron enlaces, teclado, búsqueda sin tildes, ampliación de imágenes e impresión de riesgos. Las comprobaciones automáticas de accesibilidad a 390 y 1366 píxeles complementan la revisión visual.
- Para repetir la generación, ejecutar desde la raíz `docker compose run --rm --no-deps -T node node docs/manual/lector/generar.mjs`. Abrir `docs/manual/index.html`, buscar «conservacion», ir a los plazos de privacidad y volver al índice. En Riesgos, ampliar el flujo, cerrarlo con Escape y comprobar la tabla de grados en móvil.

## Seguridad y límites

| Referencia | Alcance y evidencia de esta entrega | Pendiente |
| --- | --- | --- |
| OWASP A01 y CIS Control 6 | Se documentan permisos, vigencia y revocación. Se usaron datos sintéticos en lugar de información de empresa. | Repetir la revisión visual y de procedencia si se sustituyen capturas. |
| MITRE ATT&CK T1078 | Se revisaron las instrucciones sobre acceso, segundo factor y conexiones. Las imágenes excluyen credenciales, códigos de recuperación y sesiones privadas. | Validar los pasos cuando cambie el flujo de autenticación. |
| CIS Control 16 | El lector usa archivos locales, escape de texto y enlaces propios. La comprobación sin red no detectó llamadas externas ni errores de consola. | La prueba automatizada cubre Chromium. Queda por contrastar la navegación con lector de pantalla y otros motores. |

El cambio documenta el funcionamiento existente. Los recorridos del lector son pruebas de regresión posteriores a la redacción. No se modificaron permisos, esquemas ni operaciones del servidor. La validación de seguridad de la aplicación se mantiene en el cambio de desarrollo completo.

## Renovación de las imágenes

Se sustituyeron las 36 capturas del manual y se añadieron tres para mostrar las sugerencias de búsqueda, los ajustes de accesibilidad y el selector de cargos. Para renovarlas, prepara la revisión que vas a publicar con la base aislada de las pruebas de interfaz y los datos ficticios de `ReviewSeeder`. Usa los escenarios de `tests/browser/ux-risk-methods.spec.ts` para las dos fichas de riesgo. Revisa las capturas de Playwright a 1440 × 960 antes de copiarlas al manual. Excluye sesiones personales, credenciales y datos de clientes.

El lector reúne 39 capturas y nueve diagramas SVG. Las guías de relevo de cargos, eficacia, custodia documental, operación y conexión del asistente incluyen además cinco diagramas Mermaid con descripciones. El README y las guías reutilizan los recursos del manual.

Se regeneró el lector con `docs/manual/lector/generar.mjs`. Se comprobaron los enlaces internos y los 11 capítulos en Chromium sin red a 320, 390, 940 y 1366 píxeles. Se verificaron la carga y el texto alternativo de las 48 imágenes, la ampliación, el ancho de lectura, la búsqueda y el acceso por teclado. Queda pendiente contrastar la lectura en dispositivos físicos.
