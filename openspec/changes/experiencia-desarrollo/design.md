## Context

El proyecto dispone de comandos Docker Compose y scripts para pruebas y operación local.

## Goals / Non-Goals

Ofrecer una interfaz sencilla sobre comandos existentes. No automatizar la carga de ejemplos ni el borrado de datos.

## Decisions

Las recetas invocan los comandos existentes y permiten verlos con just --dry-run. El arranque conserva los datos y la carga de ejemplos requiere una acción explícita.

## Risks / Trade-offs

Las recetas dependen de just, Docker y los contenedores configurados. Las operaciones de inicialización requieren revisar los mensajes de los comandos subyacentes.

## Migration Plan

Instalar just y ejecutar just --list. No requiere migraciones específicas.

## Open Questions

Ninguna.

## Seguridad

El comando de consola crea una cuenta nueva con rol oficial, contraseña oculta y enrolamiento obligatorio de segundo factor. El acceso a la consola del servidor equivale a una capacidad administrativa privilegiada y debe limitarse a operadores autorizados. La operación queda registrada en bitácora. La validación local cubre identidad, entrada y auditoría. La protección del servidor, los accesos de operación y la supervisión quedan sujetos a la matriz OWASP Top 10, MITRE ATT&CK y CIS Controls documentada en docs/auditoria/seguridad.md.

La especificación de just se definió antes de implementarlo. Su verificación se hizo mediante listado y ejecución simulada, sin registrar una prueba automatizada en rojo.
