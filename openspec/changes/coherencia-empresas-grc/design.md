# Design

## Context

La única fila opcional de grupo representa al directorio. La custodia central de documentos es una decisión independiente. El servidor ya separa estas reglas al crear obligaciones.

## Goals / Non-Goals

Unificar las consultas generales y los textos. Preservar la autorización de cada recurso, la declaración y la certificación de alcance, las versiones documentales y las relaciones por empresa. Mantener el modo de configurar el grupo incluso cuando todavía no existe.

## Decisions

- Exponer en la sesión de navegación el nombre del grupo configurado a los perfiles habilitados, sin transmitir el identificador de la empresa custodia. Reservar el indicador documental existente al alta de documentos.
- Aplicar el contexto a las consultas consolidadas. Conservar la empresa de un enlace o vista guardada y los selectores de destino real. Reutilizar los componentes del sistema de diseño.
- Mantener el sello de grupo de una versión y la resolución del grupo actual para las plantillas sin sello. Cuando no exista ninguno, usar una referencia institucional neutra o de empresa.
- Revisar el catálogo de permisos y los mensajes estáticos sin cambiar códigos ni concesiones.

## Risks / Trade-offs

Los lectores restringidos deben conservar el aislamiento. Las pruebas comprueban que el contexto corporativo no amplíe el catálogo visible. El recorrido de navegador cambia de modo solo en una instalación temporal con datos sintéticos.
