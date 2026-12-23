## Context

La lectura y el listado comparten página con evidencias. La revisión tiene una página independiente con borrador, guardado automático y enlaces por versión.

## Goals / Non-Goals

Identificar los tipos de documentos y reunir las vistas sin cambiar datos, políticas, publicación, enlaces con controles ni el contenido del editor.

## Decisions

- Compartir las pestañas entre las dos páginas. Mantener la URL /revision-documental y la selección por version_id para avisos y marcadores. Activar Biblioteca en el menú y conservar Revisión documental en el buscador.
- Respetar los permisos de la sesión en ambas direcciones. Conservar el acceso directo de una cuenta que solo tenga revisión, sin ofrecer vistas ajenas.
- Usar el encabezado «Políticas, procedimientos y anexos» dentro de Documentos y explicar la asociación con controles. Mantener los filtros, los tipos permitidos y las acciones disponibles.
- Al salir de la revisión mediante pestañas, proteger el borrador como al cerrar. Mantener foco visible, estado activo y navegación adaptable.

## Risks / Trade-offs

La navegación entre páginas puede perder cambios locales. La salida espera si se está guardando y solicita confirmación si hay cambios pendientes. La vinculación de varios documentos fuera de una evaluación sigue como decisión abierta.

## Verificación y seguridad

Antes del cambio fallaron la eliminación del segundo acceso en tests/frontend/navigation.test.ts, el encabezado en tests/browser/ux-review.spec.ts y la pestaña activa en tests/browser/review.spec.ts. Después pasaron los casos de navegación, lectura, revisión por enlace, protección del autoguardado y regreso al listado. Se comprobó la vista a 375 y 1440 píxeles con detección de desbordes y revisión automática de accesibilidad.

Se verificó la separación entre lectura y revisión con ambas cuentas y la ausencia de resultados de búsqueda no autorizados (OWASP Top 10 A01 y CIS Controls 6). Los enlaces directos mantienen la autorización de versión en servidor. La comprobación de MITRE ATT&CK T1078 se limita a la visibilidad de una cuenta válida de lectura. Queda fuera una simulación de compromiso de credenciales.
