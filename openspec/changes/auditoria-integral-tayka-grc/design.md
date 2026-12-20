# Design

## Context

La propuesta explica las brechas. Hay trece capacidades en el primer cambio y ninguna archivada. El entorno de pruebas incluye PostgreSQL, Redis y un servidor para Playwright. Los datos de prueba se separan de la instalación de uso local.

## Goals / Non-Goals

Validar decisiones de autorización con operaciones observables, datos sintéticos y rutas del producto. Mantener las 28 funciones y la trazabilidad histórica. No desplegar, enviar mensajes externos, formalizar aceptación del riesgo ni introducir dependencias de nube.

## Decisions

- Contrastar el alcance original y las pruebas de negocio por número. Contar casos del catálogo visual como evidencia de componentes, nunca como recorridos funcionales.
- Resolver el contexto de autorización en el servidor. Las claves de distintos tipos pueden coincidir. Denegar las ambiguas y volver a validar el actor al ejecutar, evitando confiar en selecciones del navegador o en una autorización antigua.
- Agrupar lecturas por permiso y registro en consultas del dominio en vez de ampliar el alcance con una caché compartida. Medir consultas, percentiles locales y efectos de reintentos concurrentes sin inferir capacidad productiva.
- Usar componentes de la guía y HTML semántico, con comprobación de foco, desbordamiento y errores en Playwright. Las capturas por sí solas no demuestran acceso con teclado.

- Presentar primero los datos del trabajo actual. Diferir formularios y filtros extensos hasta que se soliciten, indicando el contexto aplicado y el siguiente paso si faltan datos. Conservar la visibilidad por perfil y las rutas a registros concretos.
- Repetir la revisión con una cuenta de oficial y datos sintéticos en una instalación desechable. Separar las comprobaciones automáticas de la inspección visual y las pruebas con personas.

## Risks / Trade-offs

- Programaciones antiguas sin propietario verificable → conservarlas y exigir intervención autorizada para su reactivación.
- Ocultamiento al revocar acceso → preservar el historial y probar proyecciones y denegaciones con distintos perfiles.
- Resultados dependientes del equipo o de las bases de alertas → indicar entorno, comandos, observaciones y límites.

## Migration Plan

Ejecutar en bases aisladas, incorporar columnas aditivas antes de habilitar el código y reconstruir recursos. Revisar filas heredadas y reiniciar trabajadores. Ante una regresión, detener planificadores, preservar las nuevas columnas y registros, volver al paquete compatible solo si conserva las denegaciones y repetir la recuperación ensayada.

## Open Questions

Quedan sujetos al entorno objetivo los umbrales de servicio y la validación externa. Las decisiones abiertas de negocio y operación se mantienen en el primer cambio.
