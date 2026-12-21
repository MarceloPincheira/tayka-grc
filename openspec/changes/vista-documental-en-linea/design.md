## Context

La biblioteca ya presenta Markdown con nodos seguros de Vue, pero obtiene el texto mediante la descarga. Algunos documentos de ejemplo están guardados como texto plano. Las referencias históricas pueden existir sin que el usuario tenga permiso para editar.

## Goals / Non-Goals

Leer la versión exacta desde el lugar de trabajo, sin persistir su contenido en el estado de navegación ni modificar versiones. Se mantienen las descargas y la exportación existentes.

## Decisions

- Consultar `GET /evidencias/versiones/{id}/vista` bajo demanda. Devolver JSON privado sin caché, con id, título, número, tipo MIME y texto. Comprobar los permisos antes y después de verificar los bytes. Registrar la consulta aparte de la descarga.
- Exponer únicamente la disponibilidad del visor junto a las referencias ya autorizadas. Mostrar Markdown con el lector actual y texto plano UTF-8 de biblioteca de hasta 256 KiB como texto literal. Conservar la descarga de los demás adjuntos.
- Abrir la lectura en un diálogo accesible, con título y versión, y conservar el estado del origen. Usar el lector también en la ficha de gestión. Descartar peticiones anteriores al cerrar o cambiar de versión.
- Escribir Tayka GRC en textos visibles y documentación. Mantener las rutas técnicas, datos y nombres de archivos.

## Risks / Trade-offs

Se prueban cambios de permiso, integridad, versiones sustituidas, contenido inerte, lectura con tablas y retorno al editor. El cliente utiliza el formato informado por el servidor.

## Migration Plan

Desplegar servidor e interfaz juntos. No hay migraciones ni cambios de datos.

## Open Questions

No hay decisiones bloqueantes. Otros formatos de previsualización quedan fuera de esta solicitud.
