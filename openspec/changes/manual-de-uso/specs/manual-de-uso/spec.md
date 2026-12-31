## Purpose

Guiar a las personas que usan el SGSI desde el acceso inicial hasta la verificación del trabajo realizado.

## ADDED Requirements

### Requirement: Cobertura funcional y uso
El manual SHALL describir los recorridos disponibles, límites de permisos, pasos y resultados, con enlaces desde el README.

#### Scenario: Localizar una tarea
- **WHEN** una persona abre el manual
- **THEN** puede localizar las funciones 01 a 29, identificar la retirada y consultar las ampliaciones y operaciones transversales
- **AND** puede volver al índice y abrir la edición de lectura local

#### Scenario: Seguir un recorrido
- **WHEN** se consulta un capítulo
- **THEN** las instrucciones indican dónde empezar, qué hacer y cómo comprobar el resultado
- **AND** el conjunto presenta al menos tres diagramas de flujo con explicaciones y capturas de la interfaz con texto alternativo

### Requirement: Publicación y confidencialidad
La documentación SHALL funcionar con recursos locales y datos de ejemplo.

#### Scenario: Abrir el README y el manual
- **WHEN** se comprueban los documentos
- **THEN** los enlaces relativos tienen destino y el README contiene al menos dos imágenes del sistema y acceso directo al manual
- **AND** las capturas provienen de ejemplos sintéticos sin datos de clientes ni secretos

#### Scenario: Renovar las imágenes tras un cambio de interfaz
- **WHEN** se publica el manual de una revisión nueva
- **THEN** se renuevan las 36 capturas existentes desde las vistas de esa revisión con ejemplos ficticios y se añaden capturas de búsqueda y accesibilidad
- **AND** los diagramas de tareas se pueden ampliar en la edición local. Cada capítulo incluye imágenes con texto alternativo y los pasos se entienden sin depender del color.
- **AND** las guías técnicas ilustran decisiones y flujos de trabajo junto a sus instrucciones. Se comprueban la navegación, los recursos y el ancho de lectura en móvil y escritorio.
