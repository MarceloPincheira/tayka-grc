# Design

## Context

El checkout de CI incluye el historial de las referencias remotas. Gitleaks encuentra tanto el dato de una prueba de alta rechazada como la suma pública de un recurso de otra rama. Los permisos, claves y datos reales quedan fuera de los informes.

## Goals / Non-Goals

Ejecutar todas las suites aplicables a cada revisión, incluidos los escenarios que modifican la configuración global. No modificar el alcance funcional ni alterar el historial.

## Decisions

- Limitar cada excepción a revisión, ruta, regla y línea. Repetir el escaneo sin red y conservar la detección para revisiones futuras.
- Ejecutar grupos y ejemplos de UX en proyectos nuevos de Compose con un único worker, PostgreSQL temporal e identidades separadas. Mantener la suite ordinaria y sus comprobaciones de accesibilidad.
- Reutilizar los comandos locales de carga y restauración, admitir tiempo suficiente y mantener la propagación de errores hasta GitHub Actions.
- Validar cada SHA remoto y sus pasos antes de dar por terminada la integración.

## Risks / Trade-offs

El aislamiento y las suites adicionales aumentan la duración. Un fallo de una comprobación debe detener la entrega y quedar visible. Las excepciones históricas pierden efecto al cambiar la revisión.

## Dependencias de la verificación

Incorporar las actualizaciones compatibles de los paquetes señalados por Composer en el archivo de bloqueo. Conservar las comprobaciones de Composer y npm, la instalación desde los archivos de bloqueo y el umbral vigente del escaneo de imágenes.

## Rama con grupo opcional y búsqueda documental

Los recorridos que cambian el grupo empresarial comparten un único trabajador y una base temporal propia. El inventario ordinario se prueba con la configuración inicial. Los servicios de inferencia y OCR se verifican por separado con la red privada de pruebas, el modelo con revisión y sumas fijadas y evidencias sintéticas.

## Concurrencia de navegador

El servidor PHP de pruebas atendía en serie a tres navegadores. Durante dos escrituras simultáneas se agotó la espera de cinco segundos en la misma ventana de ejecución. La primera prueba con tres procesos PHP resolvió los tiempos de espera en los 26 casos dirigidos. Al ampliar a la suite completa, dos transacciones de acceso y bitácora compitieron por bloqueos de PostgreSQL. Dividir Playwright en tres partes con `--shard`, cada una con servidor, base temporal, credenciales y archivos privados propios y un trabajador. Mantener las aserciones de resultado y el fallo de la entrega si falla cualquier parte. Este aislamiento de pruebas no modifica la concurrencia ni las políticas del servidor de negocio.
