## Decisions

Usar la colección filtrada de Biblioteca y la política de versiones. Resolver los nombres en la consulta existente, sin una petición por edición. Mantener el texto de la nota tal como se registró y diferenciar las observaciones del revisor. Usar una lista ordenada y detalles nativos con foco de teclado. Las diferencias de metadatos solo se calculan entre números contiguos.

## Risks / Trade-offs

Una fecha de creación no denota vigencia. Una observación no equivale a aprobación. No se infieren cambios en binarios. Verificar permisos y escape de texto (OWASP A01 y A03, MITRE T1078, CIS 6 y 16). La comparación del contenido permanece en Revisión documental.
