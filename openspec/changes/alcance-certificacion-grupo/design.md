## Context

La sección 13 del alcance funcional y la arquitectura establecen una instalación por organización y un SGSI compartido. Las sociedades distinguen el vínculo laboral y la ejecución local.

## Goals / Non-Goals

Una declaración para todo el grupo, con las sociedades incluidas al emitir cada versión. La solicitud y la respuesta de la certificadora se registran en Tayka GRC. El envío y la emisión son externos.

## Decisions

- Una versión conserva nombre del grupo, texto y lista de sociedades. Las propuestas posteriores precargan la versión anterior. Solo una confirmación externa registrada cambia el perímetro certificado.
- El alta de una sociedad modifica el directorio. Incorporarla a la declaración requiere otra versión. Una nueva declaración mantiene la cobertura certificada anterior mientras siga vigente.
- Un alcance operativo abarca un servicio y un período. Puede incluir todas las sociedades de una declaración o una sociedad concreta. Una decisión conjunta genera en una sola transacción las celdas necesarias para el seguimiento por sociedad. La empresa contratante de un titular puede ser distinta de aquella en la que ejerce.
- Cambiar de sociedad contratante requiere revisar los permisos y las asignaciones. La baja laboral del grupo sigue cerrando todos los accesos y cargos.

## Risks / Trade-offs

Una modificación de alcance podría inflar la cobertura histórica. Se conservan las referencias a la versión original y se evita transferir evidencias. La gestión de versiones requiere autorización corporativa y comprobación de la versión anterior.

## Migration Plan

Agregar las tablas de declaraciones y una referencia opcional desde alcances de servicio. Las filas operativas previas continúan siendo locales. No se infiere certificación ni se carga el nombre de un cliente como dato de instalación.

## Open Questions

La razón social, el texto definitivo del alcance y los datos emitidos son propios de cada organización.
