## Context

NavigationQuery entrega los roles de la cuenta autenticada a través de Inertia. El perfil ya consulta los datos propios con segundo factor.

## Goals / Non-Goals

Mostrar el rol en la plataforma en cada pestaña. La ficha de cargo, los perfiles de permisos, las autorizaciones por alcance y su administración pertenecen a sus respectivas vistas.

## Decisions

Usar `auth.roles` y el catálogo de nombres de Organización. Mostrar el nombre recibido si la clave es desconocida. Presentar una lista de solo lectura independiente de los formularios de nombre y contraseña.

## Risks / Trade-offs

Una cuenta puede tener permisos por otros mecanismos. El estado vacío se refiere únicamente a los roles asignados. La información mostrada no concede acceso ni determina la autorización de una acción.
