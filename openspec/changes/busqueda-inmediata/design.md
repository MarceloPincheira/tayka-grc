## Context

La cabecera conserva el foco y el alcance de sus enlaces locales. La pantalla de resultados ya ordena registros por coincidencia exacta y relevancia y valida qué registros puede ver el actor.

## Goals / Non-Goals

Reducir la navegación innecesaria. Conservar el destino completo, la búsqueda de secciones y la independencia de los filtros de las vistas. No crear un índice ni historiales de otras cuentas.

## Decisions

- Reutilizar el formulario de cabecera como ancla del panel. En móvil, medir el área disponible con VisualViewport para no tapar sugerencias con el teclado.
- Tras 300 ms de pausa, POST autenticado a /buscar/sugerencias con q en el cuerpo y protección CSRF. Reutilizar el DTO y la consulta de autorización. Devolver hasta cinco elementos con nombre, tipo, empresa y URL, sin caché ni consultas completas en bitácora.
- Guardar hasta cinco términos confirmados en sessionStorage, separados por identificador de usuario y contexto de sesión, sin resultados ni consultas parciales. Si se bloquea el almacenamiento, mantener las búsquedas en memoria durante la navegación.

## Risks / Trade-offs

Cerrar, cambiar de consulta o de página cancela la petición y descarta respuestas antiguas. Las consultas pueden ser sensibles. Limitar la retención a la pestaña, permitir borrado y volver a comprobar permisos en el servidor en cada búsqueda y al entrar en el destino.
