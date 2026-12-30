# Tasks

## 1. Transcripción y lectura

- [x] 1.1 Probar e implementar extracción estructural DOCX local con tablas y listas.
- [x] 1.2 Probar e implementar persistencia cifrada, recuperación anterior y autorización.
- [x] 1.3 Probar e implementar lectura y corrección visual con plantilla y descarga.
- [x] 1.4 Probar e implementar estados, filtros, lectura en un clic y uso en nueva versión.
- [x] 1.5 Cotejar el original, revisar la interfaz, documentar y validar regresiones.

## Evidencia de validación

- TDD de extracción y persistencia. Las pruebas detectaron el lector de Word ausente, la falta de cuerpo enriquecido en las revisiones y el rechazo de la corrección visual. La cobertura incluye tipos de nodo, combinaciones de celdas, revisión anterior, cifrado, acceso denegado, conflicto de revisión y fuente dañada.
- TDD de presentación. Las pruebas detectaron la ausencia del diseño, el tratamiento del logo, las listas en celdas y la falta de estados de disponibilidad. El recorrido de navegador verificó lectura en un clic, corrección, cancelación, descargas y cambio de plantilla conservando una tabla. Las pruebas de accesibilidad detectaron etiquetas incoherentes en dos botones.
- Regresión. Se cotejó la estructura del DOCX antes y después de procesarla con el esquema del editor, sin incorporar el archivo ni el contenido al repositorio. Los recorridos de navegador usan documentos sintéticos.
- Alcance de seguridad. Se verificaron autorización en servidor, integridad de fuente, ausencia de destinos externos activos y rechazo de contenido no admitido. Estas comprobaciones cubren los controles del diseño, sin certificar la reproducción visual de imágenes, campos complejos, colores ni paginación.
