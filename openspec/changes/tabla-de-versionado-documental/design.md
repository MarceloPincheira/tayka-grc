# Design

## Context

El ciclo documental conserva el autor en document_versions.author_id. Tanto aprobar como observar escriben reviewer_id y reviewed_at. El número pertenece al documento y es independiente de la revisión de diseño.

## Goals / Non-Goals

La tabla se compone en la hoja y sus copias sin alterar el cuerpo editable o el Markdown fuente. La clasificación describe la información. Cualquier política de acceso adicional por nivel queda fuera de este cambio.

## Decisions

- Guardar classification nullable por versión diseñada con valores public, internal, confidential y restricted. El formulario sugiere la clasificación anterior y permite borrarla. El valor nulo se imprime como «Sin clasificar».
- Una consulta de servidor construye version_rows con number (entero), author, approver, approved_on (dd/mm/aaaa), classification (etiqueta en español) y published (booleano). Solo approved, published y obsolete acreditan aprobación. Usar «Pendiente» antes de aprobar y «Sin registrar» para datos históricos ausentes.
- La vista autorizada de un documento con diseño entrega version_rows y classification (código o null). TemplatePresentation recibe las mismas filas en versionRows para exportar y calcular la huella. El diseñador usa una fila con «Por asignar» como elaborador. En la nueva versión del documento se antepone el borrador a las publicaciones anteriores.
- Incluir la tabla en la hoja después del título y antes de las secciones protegidas y del editor. Mantener nombres y valores como texto literal en todos los formatos y permitir varias páginas.
- Recargar la lectura cuando cambia el estado del documento. En instalaciones anteriores, ofrecer una nueva revisión con pie neutro para los cinco modelos de fábrica que todavía conservan el pie original y no tienen revisiones del usuario. Mantener intactas las revisiones de partida.

## Risks / Trade-offs

Los nombres corresponden a las cuentas de usuario vigentes para los identificadores históricos. No se reconstruyen nombres anteriores a partir de datos desconocidos. Queda abierta la parametrización de niveles por organización. Evitar que se interprete la publicación como fecha de aprobación.
