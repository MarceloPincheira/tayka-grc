# Proposal

## Why

Tayka GRC necesita convertir el alcance funcional acordado y su arquitectura en una aplicación real y operable que gestione gobierno, riesgos y cumplimiento para una organización con una o varias empresas y un único SGSI. Esta propuesta reúne las 28 funciones y las reglas transversales en un plan trazable, con un orden de construcción basado en dependencias; no define una demo ni un MVP.

## What Changes

- Construir el sistema completo descrito en [el alcance funcional](../../../GRC-alcance-funcional.md), incluyendo las funciones 01–28 y los procesos transversales, sin interpretar los hitos técnicos como una reducción del alcance.
- Aplicar [la arquitectura acordada](../../../Tayka-GRC-arquitectura.md): monolito modular, controles organizacionales, historial, almacenamiento de evidencias y procesamiento asíncrono.
- Formalizar comportamientos y escenarios verificables para cada capacidad; mantener la [trazabilidad](trazabilidad.md) entre las 28 funciones, sus especificaciones y pruebas.
- Mantener expresamente pendientes las decisiones no cerradas y preparar el sistema para operar sin la integración de IA prevista para el futuro.
- Exigir persistencia real, controles de acceso, trazabilidad, manejo de errores, pruebas y preparación operativa verificables para las capacidades entregadas.
- Aplicar Tailwind CSS para los estilos y verificar la seguridad propia de Tayka GRC frente a OWASP Top 10, MITRE ATT&CK y CIS Controls mediante una [matriz de validación](seguridad-validacion.md).
- Excluir los comportamientos que el alcance deja fuera: acceso por la sola condición de tercero, envío automático de documentos, promoción de simulaciones al comité y creación automática de planes desde estas.

## Capabilities

### New Capabilities

- `organizacion-accesos`: personas, cuentas, organización, RACI, permisos y accesos temporales (01, 10, 12, 15). La gestión de guardias (11) queda retirada por decisión del propietario.
- `inventarios-dependencias`: activos, proveedores, clientes, integraciones y relaciones de impacto (02–04, 14).
- `marcos-cumplimiento`: catálogos, madurez, alcance, SoA, obligaciones, correspondencias y cobertura (05–09, 13, 19–21).
- `riesgos-acciones`: evaluaciones, tratamiento, simulaciones, excepciones y acciones compartidas (16, 17, 27).
- `debida-diligencia`: cuestionarios, respuestas, entregas autorizadas y compromisos con terceros (18).
- `documentos-evidencias`: ciclo documental, evidencias, solicitudes, revisión y toma de conocimiento (22–24).
- `incidentes-auditorias`: incidentes, auditorías, hallazgos y acceso de certificación (25, 26).
- `direccion-indicadores`: panel ejecutivo, filtros, métricas y trazabilidad al detalle (28).
- `comite-suplencias`: sesiones, votaciones, actas, acuerdos y delegaciones del oficial.
- `comunicaciones-busqueda`: bandeja, chat, Slack, notas privadas y buscador con autorización.
- `intercambio-excel`: plantillas, importación incremental, validación y exportación autorizada.
- `integridad-operacion`: bitácora transaccional, archivos privados, trabajos asíncronos y servicios contenerizados.
- `seguridad-aplicacion`: controles y verificación de seguridad de Tayka GRC, separados del catálogo CIS que gestionan sus usuarios.

### Modified Capabilities

Ninguna: el proyecto todavía no tiene especificaciones base.

## Impact

El repositorio actualmente contiene documentación y configuración de herramientas, sin aplicación existente. Se incorporarán aplicación Laravel/PHP, Vue/TypeScript/Inertia, Tailwind CSS, PostgreSQL, Redis de caché y colas separados, Horizon, scheduler, almacenamiento privado de objetos, pruebas y automatización de calidad; la elección de versiones y proveedor de objetos queda pendiente. La IA/MCP es evolución futura, no una dependencia del funcionamiento ordinario.
