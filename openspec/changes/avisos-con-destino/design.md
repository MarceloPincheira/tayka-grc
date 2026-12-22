## Context

La misma apertura POST se comparte entre tres vistas. El aviso de aprobación se emite cuando todavía puede faltar la publicación.

## Goals / Non-Goals

Usar las rutas que ya abren una versión precisa y las políticas y comprobaciones del sistema. Evitar cambiar los datos del SGSI para corregir la navegación.

## Decisions

Obtener la versión de la clave del evento, nunca del texto. Resolver la disponibilidad de cada lote visible en la consulta y volver a validarla durante la apertura. Mantener los datos de la campana al mínimo. Si no hay destino, permitir el marcado manual. Tratar por separado la lectura del aviso y la confirmación del documento.

## Risks / Trade-offs

El estado puede cambiar mientras el usuario consulta la bandeja. Si la versión ya no es accesible se conserva la protección del recurso. Comprobar las consultas por lote y el tratamiento de enlaces anteriores.
