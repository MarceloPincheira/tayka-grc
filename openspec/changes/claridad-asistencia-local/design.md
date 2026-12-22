# Diseño de asistencia local

## Context

LocalQuery entrega las instalaciones autorizadas de la cuenta, indica cuáles admiten fragmentos y distingue la capacidad administrativa. La proyección `connected` permite distinguir las instalaciones a la espera del canje. LocalPolicy limita cada operación a la intersección de permisos vigentes y consentimiento.

## Goals / Non-Goals

Aclarar los pasos habituales y reservar las acciones opcionales para cuando se necesitan. Se conservan las rutas, los permisos del servidor, las condiciones de envío y las aplicaciones compatibles.

## Decisions

- Mostrar el estado con texto y el componente de estado de Tayka GRC. Identificar lo que el titular autorizó en la conexión, ya que los límites pueden reducirse después.
- Usar un desplegable nativo para compartir. Mantener el origen y el identificador juntos y asociar ayuda específica a la entrada. El GET de revisión sigue separado del POST de autorización.
- Mantener las acciones de revocación, los envíos pendientes y los permisos fuera de la selección de fragmentos.

## Risks / Trade-offs

- Un identificador puede ser interno. La ayuda identifica el registro requerido por SharedContent y ReviewAssistant y evita asumir que cada pantalla muestra el dato.
- Frente a OWASP A01, MITRE ATT&CK T1078 y CIS 6 y 16, las decisiones siguen en el servidor. Vitest comprueba la selección y Playwright la separación de controles sin transmitir contenido. La prueba visual con datos sintéticos no acredita por sí sola la autorización del servidor.
