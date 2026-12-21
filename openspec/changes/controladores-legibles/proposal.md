## Why

Leer la página de controles exige seguir índices de matrices, permisos, consultas, validación y respuestas HTTP en un mismo método. La dependencia directa de DB se repite en 21 controladores. Esto dificulta rastrear una decisión tanto en una revisión humana como con asistencia automática.

## What Changes

- Separar la preparación de pantallas y las operaciones de negocio de los controladores en los módulos del monolito.
- Aplicar el mismo límite al middleware de navegación, sesión y segundo factor que se ejecuta antes de los controladores.
- Nombrar los pasos, simplificar las expresiones y hacer explícitos los datos que cruzan cada límite.
- Incorporar comprobaciones de arquitectura y regresión para proteger estos límites y el comportamiento.

## Capabilities

### New Capabilities

- `legibilidad-de-controladores` — Responsabilidades comprobables y flujos localizables desde una ruta hasta la consulta o acción correspondiente.

## Impact

Código PHP de los módulos, referencias de consola, pruebas y guía de arquitectura. Se mantienen rutas, esquema de datos, permisos, interfaz y contratos de respuesta.
