# Design

## Context

La biblioteca y Revisión usan el mismo identificador de versión. La consulta de Revisión exige una versión confirmada sin daños, administrable o pendiente de aprobación para esa persona. Asistencia local ya permite preparar una capacitación y luego elegir la conexión.

## Goals / Non-Goals

Conservar la selección durante estas transiciones sin cambiar contratos, políticas ni datos. Las búsquedas y ediciones permanecen en la pestaña original. Fuera de alcance quedan persistir filtros tras recargar y conceder permisos.

## Decisions

- Reutilizar los parámetros de destino existentes y reemplazar solo la entrada actual al abrir o cerrar el lector. Validar un identificador decimal único contra las filas visibles.
- Abrir la revisión cruzada en otra pestaña, avisándolo en el enlace. Usar el mismo buscador de títulos y códigos sin tildes que en la biblioteca.
- Pasar a Asistencia local solo el tipo y el número del archivo. La URL preselecciona el formulario, sin consulta de contenido. El servidor sigue autorizando cada revisión y cada envío.

## Risks / Trade-offs

Una URL puede ser antigua o ambigua. Mostrar un aviso neutro cuando el servidor ya no incluye la versión. Mantener las comprobaciones de clasificación restringida y evitar incluir texto, nombres de archivo o conexiones en los enlaces de preparación.

## Verification

El ciclo de Vitest en el contenedor de Node empezó con nueve fallos en los casos nuevos porque aún faltaban los resolutores. Tras implementar, pasaron las 24 pruebas de `library-destination`, `library-content`, `review-destination`, `review` y `assistance`. Se comprobó también el tipado con `node --run check`.

Se ampliaron como regresiones posteriores los recorridos de Playwright `ciclo-historial-documentos`, `ciclo-cumplimiento`, `review`, `compliance` y `assistance`. La ejecución de navegador se documenta por separado en la revisión global.

## Security

- OWASP A01 y CIS Control 6. El enlace selecciona entre filas visibles. Las pruebas cubren ID ausente, no visible, repetido o ambiguo, falta de permiso de navegación y versión dañada. La consulta de Biblioteca sigue en `DocumentLibraryQuery`, y la apertura de Revisión en `ReviewPolicy::version`.
- MITRE ATT&CK T1078. Para limitar qué puede hacer una sesión ya iniciada, el enlace de incorporación no incluye texto, conexión ni consentimiento. Se comprobó el filtrado de conexiones inactivas o sin permisos de contenido restringido según los datos visibles. `SharedContent` vuelve a aplicar los permisos efectivos al revisar y autorizar.
- Alcance limitado a la navegación. Queda fuera de estas pruebas la revocación concurrente de permisos durante una revisión. No se realizaron envíos reales ni cambios de esquema o reglas de negocio.
