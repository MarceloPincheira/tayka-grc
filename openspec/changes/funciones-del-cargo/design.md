## Context

La sección 12 del alcance funcional conserva áreas, cargos, funciones y asignaciones fechadas. La separación interna queda abierta en la arquitectura. El requisito de organización y accesos mantiene los tres catálogos. La función de una asignación identifica una actividad realizada bajo un cargo, empresa, área y período.

## Goals / Non-Goals

Definir un cargo con sus actividades incluso cuando no hay titular. Mantener el catálogo de funciones reutilizables, las asignaciones actuales y el historial. Quedan fuera la concesión de permisos, la reasignación de personas y la eliminación de actividades.

## Decisions

- Conservar la descripción breve y añadir un texto opcional `duties` solo a los cargos. Admitir hasta 12 000 caracteres para poder pegar un perfil de varias páginas sin interpretar su formato. Mostrar saltos de línea y tratar el contenido como texto plano. La búsqueda incluye este campo. Mantener la selección de actividades del SGSI dentro de un desplegable opcional, sin convertir los párrafos en registros del catálogo ni generar vínculos automáticos.

- Compartir la definición de una función entre cargos mediante una tabla de pares únicos. Solo la selección explícita establece el perfil del cargo. Mostrar por separado las funciones que constan en las asignaciones previas y permitir reutilizarlas sin inferir obligaciones.
- Guardar la selección en la transacción y revisión del cargo. El campo opcional `function_ids` ausente conserva los vínculos y una lista vacía explícita los retira. Las altas y correcciones de funciones se guardan en su catálogo inmediatamente y se avisa de este efecto.
- Mantener las actividades disponibles desde Cargos y dirigir los enlaces anteriores a esa sección. Al asignar una persona, distinguir las funciones del cargo del resto de funciones comunes.
- Conservar la validación del oficial y el control de versiones. Registrar cambios en bitácora sin alterar titulares ni otorgar permisos.

## Risks / Trade-offs

Una función puede ser compartida. La interfaz debe advertir el alcance de una corrección. Desvincularla mantiene las referencias de asignación originales. El perfil puede evolucionar independientemente del historial de trabajo.

## Verification

Se validaron los permisos de Organización y la integridad de los perfiles en una base de pruebas aislada. La revisión abarca este flujo y los accesos de las cuentas de oficial, técnico, arranque y comité.

| Riesgo | Comprobación y evidencia | Pendiente |
| --- | --- | --- |
| Acceso indebido a funciones. OWASP A01, MITRE ATT&CK T1078 y CIS 6 | `tests/Feature/Identity/PositionFunctionsTest.php` comprueba que los vínculos solo llegan al oficial y que otras cuentas no pueden cambiarlos. El controlador consulta la política y la acción la vuelve a comprobar antes de aceptar relaciones. | El administrador de cada instalación debe revisar las cuentas con rol de oficial. |
| Alteración de relaciones o historial. OWASP A04, MITRE ATT&CK T1565.001 y CIS 3 | Las pruebas de funciones y de catálogos de Organización cubren duplicados, identificadores inexistentes, reenvío de una revisión antigua, exclusión de otros catálogos y conservación de asignaciones. El cambio queda registrado con el autor autenticado en la misma transacción. | La organización decide qué actividades de asignaciones anteriores pasan al perfil. |
| Confusión entre asignación y acceso. OWASP A01 y CIS 6 | `tests/frontend/positionFunctions.test.ts` y `tests/browser/organization-catalogs.spec.ts` distinguen el perfil del historial, la reutilización y las opciones de asignación. El flujo conserva las autorizaciones independientes del cargo. | El oficial debe verificar los permisos individuales al cambiar titulares. |

No se probaron configuraciones externas ni cuentas reales. El alcance de las pruebas locales se complementa con la matriz del proyecto en `docs/auditoria/seguridad.md`.

La ampliación de texto libre se probó primero con fallos por ausencia del campo, su validación y su búsqueda. `PositionFunctionsTest` cubre permisos de consulta y edición, revisión, bitácora, límite, omisión, borrado y conservación de asignaciones. `positionFunctions.test.ts` comprueba la búsqueda por el texto de la ficha sin vínculos. `organization-catalogs.spec.ts` verifica en escritorio y móvil que el campo admite párrafos y viñetas, se recupera al recargar y se conserva al abrir el selector opcional. Recursos Humanos debe revisar el contenido de cada perfil antes de incorporarlo.
