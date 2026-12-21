## Purpose

El OSI diseña plantillas del grupo y los autores autorizados las usan sin alterar ni el diseño protegido ni el historial documental.

## ADDED Requirements

### Requirement: Administrar plantillas del SGSI
Tayka GRC SHALL permitir al OSI habilitado crear, duplicar, editar y consultar revisiones de plantillas compartidas por el grupo desde Biblioteca.

#### Scenario: Elegir un punto de partida
- **WHEN** el OSI entra en Plantillas
- **THEN** los únicos modelos iniciales son Política, Procedimiento, Instrucción técnica, Manual y Acta de comité
- **AND** puede buscar, previsualizar el resultado, personalizar un modelo o crear otro desde cero.

#### Scenario: Actualizar una biblioteca con el catálogo anterior
- **WHEN** se actualiza una instalación que recibió los diez modelos originales
- **THEN** se eliminan los modelos iniciales sin uso Registro, Informe de auditoría, Informe de riesgos, Declaración de aplicabilidad y Plan de tratamiento
- **AND** si uno respalda un documento se retira de la selección para documentos nuevos y se preservan la lectura, exportación y continuidad de sus versiones
- **AND** se conservan Acta de comité, las plantillas personalizadas y las creadas por usuarios, incluso si comparten nombre con un modelo retirado.

#### Scenario: Guardar y reutilizar con permisos
- **WHEN** el OSI guarda un cambio
- **THEN** se crea una revisión inmutable, con autor y fecha, se registra la operación sin contenido en la bitácora y se rechazan cambios sobre una base obsoleta
- **AND** un autor con permiso de gestión puede usar plantillas adecuadas a su tipo documental, pero solo el OSI puede alterar su definición.

### Requirement: Diseñar documentos visualmente
Tayka GRC SHALL ofrecer un editor WYSIWYG y una vista previa de impresión con el formato y los campos de la plantilla.

#### Scenario: Componer un documento
- **WHEN** el autor escribe, arrastra una imagen local, la mueve, la alinea, cambia su tamaño o añade una tabla
- **THEN** puede editar título, listas, estilos, fuente, tamaño, color, interlineado, alineación, saltos de página, celdas combinadas y bordes
- **AND** los datos visuales se recuperan al reabrir la versión sin solicitudes a imágenes externas.

#### Scenario: Configurar la página y las zonas protegidas
- **WHEN** el OSI elige A4 o Carta, orientación, márgenes, fuente, color, encabezado y pie
- **THEN** puede colocar el logo en distintas zonas, alinearlo y dimensionarlo, y proteger texto corporativo antes y después del cuerpo
- **AND** el autor edita el cuerpo de su copia sin modificar estas zonas.
- **WHEN** usa campos de grupo, código, título, versión, aprobador, vigencia, historial y páginas
- **THEN** se completan con datos autorizados del documento y se distingue una aprobación pendiente de una ya registrada.

#### Scenario: Evitar pérdidas durante la edición
- **WHEN** se está procesando una imagen local
- **THEN** se bloquean el guardado, los cambios de plantilla y la vista de impresión hasta que termine la inserción.
- **WHEN** el OSI modifica la plantilla y trata de recargar la página
- **THEN** se advierte de los cambios sin guardar.
- **WHEN** otro OSI ha guardado primero una revisión
- **THEN** el diseñador conserva el trabajo en curso y permite guardarlo como una copia independiente.

### Requirement: Conservar versiones y descargas
Tayka GRC SHALL vincular el contenido visual y la revisión a cada versión protegida por la política documental, y mantener la fuente y las emisiones anteriores.

#### Scenario: Publicar y descargar
- **WHEN** el usuario autorizado abre o descarga una versión creada con plantilla
- **THEN** puede previsualizarla, descargar Word editable, PDF paginado y Markdown portátil, conservando la fuente exacta y el ZIP
- **AND** los cambios de plantilla posteriores no sustituyen el diseño de una versión anterior, ni invalidan sus aprobaciones
- **AND** se conservan el funcionamiento de Markdown sin plantilla, los originales adjuntos y sus transcripciones.

#### Scenario: Rechazar entradas indebidas
- **WHEN** se intenta leer una versión sin acceso, modificar zonas bloqueadas, mezclar adjunto y contenido visual o guardar recursos remotos, imágenes inválidas o estructura fuera de los límites
- **THEN** el servidor rechaza la operación antes de exponer el contenido o confirmar la versión.
