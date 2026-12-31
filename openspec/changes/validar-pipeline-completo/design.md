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

## Concurrencia de navegador

El servidor PHP de pruebas atendía en serie a tres navegadores. Durante dos escrituras simultáneas se agotó la espera de cinco segundos en la misma ventana de ejecución. La primera prueba con tres procesos PHP resolvió los tiempos de espera en los 26 casos dirigidos. Al ampliar a la suite completa, dos transacciones de acceso y bitácora compitieron por bloqueos de PostgreSQL. Dividir Playwright en tres partes con `--shard`, cada una con servidor, base temporal, credenciales y archivos privados propios y un trabajador. Mantener las aserciones de resultado y el fallo de la entrega si falla cualquier parte. Este aislamiento de pruebas no modifica la concurrencia ni las políticas del servidor de negocio.

## Revisión de Dependabot

- Integrar las propuestas 14, 15, 16 y 18. Al resolver los cambios compartidos de Composer, comprobar la versión y la referencia de cada paquete contra las propuestas aceptadas. Laravel 13.50.0 ya cubre la actualización a 13.49.0 de la propuesta 17.
- Mantener la imagen de PHP 8.4. La instalación simulada con PHP 8.6 y las herramientas de desarrollo falla porque ParaTest 7.20.0 admite PHP 8.3 a 8.5. Volver a evaluar la propuesta 12 cuando Pest y ParaTest sean compatibles y ejecutar la suite completa en la nueva imagen.
- Para el riesgo de dependencias comprometidas ([OWASP A03:2025](https://owasp.org/Top10/2025/A03_2025-Software_Supply_Chain_Failures/), [MITRE ATT&CK T1195.001](https://attack.mitre.org/techniques/T1195/001/) y [CIS Control 16](https://www.cisecurity.org/controls/application-software-security)), la revisión abarca los archivos de bloqueo, los requisitos de plataforma y las auditorías de Composer y npm. Los resultados se complementan con las pruebas funcionales y los escaneos de CI de cada revisión. La auditoría de avisos conocidos no cubre por sí sola la procedencia del código.
