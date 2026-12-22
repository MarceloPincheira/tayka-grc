# Design

## Context

El formulario manual aceptaba cualquier sesión capaz de recibir algún contenido. La revisión de un archivo, material de capacitación, respuesta aprobada, decisión de control o corte siempre utiliza la clasificación restringida. Una versión, un documento vigente o una evidencia requieren comprobar el registro concreto.

## Goals / Non-Goals

Mostrar qué conexión sirve para la fuente manual o contextual, sin modificar permisos ni automatizar solicitudes o envíos.

## Decisions

- Proyectar un indicador de contenido restringido derivado de la intersección que ya calcula LocalPolicy para la operación de contenido. Mantener la lista de clasificaciones consentidas para su consulta.
- Aplicar la misma función de compatibilidad al formulario manual, a los enlaces contextuales y a la validación de la acción. Explicar el permiso que falta y mantener disponibles los tipos cuya clasificación depende del registro.

## Risks / Trade-offs

La autorización puede cambiar después de cargar la página. El servidor sigue verificando la operación, la clase y el registro en cada solicitud. La interfaz no decide permisos.

## Verification

- Ciclo TDD comprobado. Antes del cambio fallaron en Pest la lista de campos de la conexión y el escenario de retiro parcial por ausencia del indicador de permiso efectivo. En Vitest la selección de archivo con permiso solo interno devolvía verdadero.
- Tras el cambio pasaron las 18 pruebas de `tests/Feature/Assistance/LocalTest.php` (542 aserciones en base temporal y discos aislados) y las 11 de `tests/frontend/assistance.test.ts`.
- La prueba de navegador de `tests/browser/assistance.spec.ts` cubre el aviso accesible y el cambio entre archivo, capacitación y documento. Su ejecución corresponde a la verificación conjunta de la rama.

## Security

La revisión de control de acceso cubre OWASP A01, CIS Control 6 y el escenario de uso de una cuenta válida de MITRE ATT&CK T1078. Pest comprueba el rechazo de la petición directa tras retirar el permiso restringido y la proyección de campos públicos. El nuevo indicador refleja la intersección entre el consentimiento y la regla vigente sin ampliar permisos. Quedan fuera la evaluación del software del proveedor y la comprobación de cuentas reales. Una sesión abierta puede mostrar el estado anterior hasta recargar, por lo que cada petición conserva el control del servidor.
