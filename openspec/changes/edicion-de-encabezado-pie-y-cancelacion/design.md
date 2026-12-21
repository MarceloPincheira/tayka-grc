## Context

La Biblioteca ya almacena encabezado y pie como texto con campos. El diseño de cada versión se vincula a una revisión inmutable. Se reutiliza WorkDialog con confirmación nativa y botones del sistema de diseño.

## Goals / Non-Goals

Ofrecer edición local en la hoja y confirmación explícita. El OSI administra la plantilla. Quien puede redactar una copia puede ajustar sus dos franjas. Los avisos de antes y después del cuerpo y el logo del grupo conservan sus permisos. Los adjuntos y Markdown libre mantienen su formato.

## Decisions

- Mantener layout.header y layout.footer de hasta 180 caracteres y campos conocidos. Añadir layout.headerStyle y layout.footerStyle opcionales. Si existe un estilo incluye todos los atributos {align: left|center|right, fontFamily: Arial|Times New Roman|Courier New, fontSize: entero 8..14, color: #rrggbb, bold: boolean, italic: boolean}. Sin estilo siguen los valores históricos. El formato se aplica a la franja completa.
- Recibir page_sections como cadena JSON opcional en el formulario de documentos con plantilla. Solo admite las cuatro claves anteriores (header, footer, headerStyle, footerStyle), todas opcionales, incluidos textos vacíos. Guardar las variaciones cifradas en document_designs.editor. DocumentDesign::forVersion devuelve page_sections como mapa opcional con las diferencias y template.layout original. Las vistas y TemplatePresentation::forVersion aplican los cambios sobre ese diseño por copia. No duplicar el logo, cifrar contenido privado y limitar la información de bitácora.
- En la página se muestran acciones para editar ambas zonas y campos de texto con estilo. La lectura permanece sin herramientas. Cancelar siempre confirma. X, Escape y fondo confirman si hay cambios. Las acciones de cancelación no envían el formulario ni validan sus campos.

## Risks / Trade-offs

Los márgenes y las fuentes limitan la altura impresa. El PDF sirve de vista de impresión. Markdown mantiene el texto y carece de paginación. Queda abierta la capacidad de combinar varios estilos dentro de una misma franja.

## Evidencia de implementación

- Antes de implementar, Pest mostró que el servidor rechazaba los estilos de plantilla, perdía los cambios por versión y aceptaba ajustes sin plantilla. Las pruebas de exportación mostraron que el PDF mantenía la tipografía general y las copias ignoraban los ajustes.
- Vitest comprobó la ausencia de la función para separar las diferencias de cada versión. Playwright falló al buscar **Cancelar** y **Editar encabezado**. Los casos pasaron al incorporar los cambios.
- Como regresión posterior se amplió el recorrido para cambiar de modelo y volver, comprobar que la ventana se mantiene abierta durante un guardado pendiente y medir el ancho en móvil. La guía de uso está en [Biblioteca documental](../../../docs/gestion-documental.md#editar-el-encabezado-o-el-pie-de-página).
