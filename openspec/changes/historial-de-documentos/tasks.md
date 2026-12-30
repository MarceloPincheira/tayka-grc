## 1. Historial

- [x] 1.1 Probar el alcance y presentar nombres solo para versiones autorizadas.
- [x] 1.2 Probar cambios de metadatos, cronología, navegación y accesibilidad, e implementar el panel.
- [x] 1.3 Documentar y validar en navegador, pruebas de regresión y análisis estático.
- [x] 1.4 Acotar la vista previa de gestión y comprobar lectura ampliada y por teclado en documentos extensos.

## Evidencia de validación

- TDD. Pest detectó la ausencia de datos de elaboración y aprobación en la colección autorizada. Vitest detectó la falta de comparación y de formato de fecha. Los recorridos de navegador fallaron por la ausencia del historial al abrir la ficha y de una región de vista previa acotada.
- Regresión. Se comprobó la separación de lectores y gestores, la ocultación de versiones ajenas y la diferencia entre observación y aprobación. Se revisó la cronología de tres ediciones, la navegación por teclado, la conservación de filtros y la lectura de un documento largo sin recargar su contenido en cada cambio de tamaño.
- Alcance de seguridad. Se comprueban permisos por versión y exposición mínima de datos en la respuesta. Las notas se presentan como texto. La cronología no concede acceso a contenido ni sustituye la comparación documental.
