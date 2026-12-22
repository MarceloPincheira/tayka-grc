# Design

## Context

La sección 22 de GRC-alcance-funcional y la arquitectura de almacenamiento privado de Tayka GRC exigen conservar la versión exacta. Ya se guardan la huella del original y las de sus ejemplares.

## Goals / Non-Goals

Distinguir la referencia que corresponde a cada archivo en los dos orígenes. Mantener intactas las decisiones, el contenido, las emisiones anteriores y los permisos. La verificación de firmas y la comparación semántica quedan fuera.

## Decisions

- Consultar el detalle privado por versión y autorizar los históricos en el servidor. La tabla en pantalla puede mostrar huellas autorizadas del historial. La copia portátil solo incluye la de la versión exportada porque se comparte entre usuarios con permisos históricos diferentes. Cambiar la identidad de presentación separa las nuevas copias.
- Los archivos Word y PDF se identifican mediante su emisión guardada. El Markdown transformado se identifica al descargarlo y su huella se muestra durante la sesión. Todos los valores proceden del servidor.
- Presentar los valores en un bloque desplegable, con texto seleccionable, ajuste de línea, etiquetas y confirmaciones de copia accesibles.

## Risks / Trade-offs

Los controles de autorización y descarte de respuestas tardías evitan mezclar permisos y versiones (OWASP A01, MITRE ATT&CK T1078, CIS 6). La bitácora registra fallos sin contenido ni huellas completas (CIS 8). Un hash de contenido identifica bytes del original, incluidos los metadatos internos de un PDF o DOCX subido. La apariencia de la copia se verifica sobre el archivo final.
