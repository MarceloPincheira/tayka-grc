## Context

La sección 3 de la arquitectura define un monolito modular Laravel. El límite de cada capacidad sigue siendo su primer directorio dentro de app.

## Goals / Non-Goals

Facilitar el recorrido desde una ruta hasta la consulta, política o acción y permitir detectar nuevas clases mal ubicadas. No cambiar tablas, contratos de Inertia ni reglas de negocio.

## Decisions

- Usar Http/Controllers, Http/Middleware, Data, Models, Queries, Policies, Actions, Services y Console/Commands solo donde hay clases de ese tipo. Data agrupa los DTO de Spatie. Conservar el submódulo OAuth y separar servidores y herramientas MCP.
- Mantener el modelo de usuario central y el punto de entrada del trabajo de entrega existente por su identidad persistida. Mantener los proveedores del framework en su directorio habitual.
- Validar referencias por nombre completo. Hay DTO homónimos en diferentes capacidades. Comprobar rutas y comandos antes y después, y ejecutar el conjunto de pruebas en PostgreSQL aislado.

## Risks / Trade-offs

La carga optimizada de Composer y los procesos persistentes pueden retener rutas antiguas. Actualizar la carga automática, reiniciar procesos y comprobar el arranque. La reversión consiste en restaurar el árbol anterior y reconstruir las mismas cachés sin tocar datos.

## Interfaz y pruebas

Dentro de cada módulo en Pages se dejan como vistas Vue de primer nivel solo las entradas de Inertia. Los componentes se reúnen por función. Los tipos y utilidades compartidos conservan su ámbito. La resolución de vistas cubre la raíz y las páginas de los módulos. Las pruebas de aceptación de Workspace y de los servicios transversales siguen los directorios de sus capacidades. Las pruebas del sistema de diseño y de preparación de datos conservan sus recorridos independientes.
