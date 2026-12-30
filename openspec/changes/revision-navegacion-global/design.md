## Context

El usuario puede entrar por el menú, por un aviso o mediante una búsqueda. La búsqueda actual asocia palabras con el módulo padre, incluso si existe una pestaña concreta. Mi trabajo solo se encuentra en el inicio. El ancho intrínseco de algunos campos desborda los paneles.

## Goals / Non-Goals

Facilitar el primer uso y la ubicación de las tareas en móvil y escritorio. Conservar los favoritos, la búsqueda de registros, los avisos, el calendario y las restricciones de servidor. Quedan fuera el rediseño de permisos, la emisión de certificados y la carga de datos.

## Decisions

- Centralizar las etiquetas y rutas en el índice de navegación y compartirlo entre la cabecera y los resultados. Calcular coincidencias en memoria evita enviar cada tecla al servidor.
- Usar enlaces nativos con foco, Escape y navegación por teclado. Enviar la búsqueda continúa abriendo los resultados completos.
- Consultar la política de documentos para ofrecer plantillas solo a gestores. Ofrecer lecturas a los demás usuarios y respetar las categorías del inventario.
- Reutilizar la consulta personal de capacitación para excluir registros ajenos y aprobados incluso si el actor es también gestor. El plazo conserva la fecha civil del curso.
- Corregir anchos en origen sin ocultar el desbordamiento de la página.
- Mantener un conjunto de grupos abiertos en el layout compartido. Cada destino añade su grupo y cada botón alterna únicamente el suyo. Recordar la selección del usuario por cuenta en la pestaña y restaurar solo grupos visibles. Si el almacenamiento está bloqueado, conservar la selección en memoria al navegar con Inertia.

## Risks / Trade-offs

Una búsqueda ambigua puede generar muchos enlaces. Limitar las sugerencias y conservar todos los destinos en la página de resultados. La interfaz orienta pero cada destino vuelve a autorizar al actor. Revisar el recorrido de teclado y el perfil móvil con datos sintéticos.
