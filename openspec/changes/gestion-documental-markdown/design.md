## Context

Las funciones 22 y 24 distinguen la publicación de la aprobación, y la autorización de la obligación de lectura. La gestión se realiza para el grupo aunque una sociedad administre el documento.

## Goals / Non-Goals

Identificar los documentos por su ficha y sus versiones por número. Reducir copias, conservar decisiones históricas y ofrecer una biblioteca de consulta interna. Los formatos ofimáticos heredados se conservan sin inferir su contenido o vigencia.

## Decisions

- El texto se almacena cifrado en la misma bóveda que los archivos. El contenido se solicita bajo demanda con comprobación de integridad y autorización. El editor no persiste borradores en el navegador.
- Cada guardado crea un borrador inmutable. Se valida la versión de partida para evitar sobrescribir otra edición. Los cambios no sustituyen lo publicado hasta la entrada en vigor.
- La audiencia interna se activa por versión y requiere afiliación vigente y cuenta habilitada. Se mantienen permisos explícitos. La obligación de lectura se determina por separado.
- Las copias exportadas se generan bajo demanda, sin recursos externos. Siempre identifican la versión. Los controles conservan su asociación histórica exacta.

## Risks / Trade-offs

Una clasificación incorrecta podría difundir información. El acceso ampliado parte desactivado, se hace visible al decidir y no se hereda de una carpeta. La procedencia es una nota interna para revisión. La verificación de originales, la conciliación entre repositorios y la asignación de responsables corresponden al equipo del SGSI.

## Migration Plan

Añadir columnas opcionales y mantener restringido lo existente. Probar sobre bases aisladas antes de habilitar el flujo local. Para revertir la interfaz conservar columnas y objetos ya creados.

## Open Questions

Por acordar con cada organización, qué fuentes se aceptan para iniciar la consolidación y quién valida las diferencias entre copias. Sin decisión automática.

## Edición, compatibilidad y copias

El modo inicial es visual. La fuente Markdown se edita opcionalmente y las tablas usan filas de encabezado. Las versiones adjuntas conservan sus originales. Se puede introducir el contenido en un borrador editable sin atribuirle una aprobación previa. La conversión automática de formatos opacos y el renderizado de Mermaid quedan fuera de esta decisión.

El texto se limita a 256 KiB. Las copias incluyen título, identificador, versión, estado y período. Para una representación segura se limita la complejidad de las tablas y la estructura. En caso de rechazo el original sigue disponible. Las tablas anchas requieren revisar la orientación del papel.
