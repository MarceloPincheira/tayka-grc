## Context

La lectura y el listado comparten página con evidencias. La revisión tiene una página independiente con borrador, guardado automático y enlaces por versión.

## Goals / Non-Goals

Identificar los tipos de documentos y reunir las vistas sin cambiar datos, políticas, publicación, enlaces con controles ni el contenido del editor.

## Decisions

- Mantener el encabezado «Políticas, procedimientos y anexos» y explicar la asociación con controles.
- Abrir Aprobaciones e impacto dentro del modal de Documentos y cargar los datos cuando se despliega. El servidor comprueba la autorización de la versión. Mantener el circuito de decisión en el mismo modal.
- Resolver enlaces anteriores de revisión hacia Documentos y, cuando identifican una versión, abrir el modal en Aprobaciones e impacto.
- Retirar el listado y la página independiente, incluidas las observaciones por línea y las interfaces duplicadas de lectura, fuentes, comparación y borrador. Conservar los datos históricos y las operaciones existentes para integraciones.

## Risks / Trade-offs

Las operaciones de revisión deben seguir validando la empresa y la versión desde el servidor. La vinculación de varios documentos fuera de una evaluación sigue como decisión abierta.

## Verificación y seguridad

Antes del cambio fallaron la eliminación del segundo acceso en tests/frontend/navigation.test.ts, el encabezado en tests/browser/ux-review.spec.ts y la pestaña activa en tests/browser/review.spec.ts. Después pasaron los casos de navegación, lectura, revisión por enlace, protección del autoguardado y regreso al listado. Se comprobó la vista a 375 y 1440 píxeles con detección de desbordes y revisión automática de accesibilidad.

Se verificó la separación entre lectura y revisión con ambas cuentas y la ausencia de resultados de búsqueda no autorizados (OWASP Top 10 A01 y CIS Controls 6). Los enlaces directos mantienen la autorización de versión en servidor. La comprobación de MITRE ATT&CK T1078 se limita a la visibilidad de una cuenta válida de lectura. Queda fuera una simulación de compromiso de credenciales.

La prueba de navegación por tarea falló primero por falta de una vista legible de la versión. Después se comprobó en escritorio y móvil la lectura del encabezado con formato, el autoguardado de negrita en el borrador, la conservación del original al comentar y la protección de cambios al salir. También se comprobó el acceso a la regla de aprobación asociada a la empresa administradora.

En la consolidación, las pruebas fallaron primero porque el enlace anterior seguía sirviendo la página independiente y el modal carecía de Aprobaciones e impacto. Después se verificaron el enlace a la versión, el guardado de la regla en escritorio y móvil y el retorno a la lista al cerrar. Las pruebas de permisos comprobaron que una cuenta de lectura no puede consultar la nueva ruta y que la respuesta de configuración excluye el contenido, los comentarios y el borrador.
