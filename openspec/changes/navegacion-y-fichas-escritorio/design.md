## Context

El alcance funcional y la arquitectura de Tayka GRC mantienen permisos por recurso y alcance. La guía de diseño da prioridad al escritorio. Varios destinos comparten páginas Inertia y parámetros de URL.

## Goals / Non-Goals

Separar la tarea del módulo técnico, conservar enlaces compartidos y reducir el coste de consultar y volver. Se mantienen el modelo de negocio, las políticas y las rutas de escritura.

## Decisions

- Resolver los grupos desde los destinos habilitados por el servidor y la URL, con prioridad a la sección específica. Así se evitan menús mantenidos por rol en el cliente y se conservan concesiones excepcionales.
- Conservar las páginas de Inventario, Organización, Evidencias y Resumen con sus parámetros. Compartir una página evita duplicar lógica de validación y formularios entre rutas.
- Extender el diálogo nativo con variante lateral para consultas y usar un resumen común en las fichas. Mantener rutas propias para expedientes con matriz, auditoría o seguimiento largo y diálogos centrales para acciones breves.
- Emplear los componentes de Design, los estilos Tailwind y botones semánticos. La prioridad se deriva del estado ya autorizado. La lectura del historial queda separada de la escritura.
- En la barra compacta de 72 px, centrar los enlaces respecto de toda la barra y reservar espacio simétrico para el desplazamiento nativo. Ampliar el límite del contenido en modo compacto para aprovechar pantallas de escritorio de 1920 px.
- Situar la etiqueta flotante en el centro visible del enlace con puntero o foco. Recalcular su posición al desplazar la lista y redimensionar la ventana. Ocultarla si el centro queda fuera de la lista.

## Risks / Trade-offs

- Un enlace antiguo podría apuntar a una vista oculta. Se prueban enlaces directos, pestañas, permisos restringidos y retorno.
- Una cabecera extensa podría ocultar campos. Se verifican ambas resoluciones de escritorio, teclado y regresión móvil.
- Se revisan autorización, exposición de datos y acciones sensibles respecto de OWASP, MITRE ATT&CK y CIS Controls en el alcance de este cambio.

## Migration Plan

Compilar los recursos y desplegarlos junto con las propiedades compartidas. Revertir el conjunto si es necesario, sin migración de datos.

## Open Questions

Queda abierta la preferencia de conservar grupos expandidos entre sesiones. Se conserva la preferencia actual de barra compacta y se parte del destino activo.
