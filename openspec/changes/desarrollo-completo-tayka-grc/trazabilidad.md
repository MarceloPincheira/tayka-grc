# Trazabilidad del alcance funcional

Esta matriz relaciona cada función del [alcance funcional](../../../GRC-alcance-funcional.md) con la especificación propuesta y un criterio representativo para su futura prueba. **Todas las funciones están pendientes de implementación y prueba.** Los criterios indicados no sustituyen el resto de los requisitos de las fuentes y las especificaciones.

| Función | Especificación | Comprobación representativa pendiente |
| --- | --- | --- |
| 01. Usuarios y cuentas | [Organización y accesos](specs/organizacion-accesos/spec.md) | Baja global revoca acceso y conserva historia; traslado conserva cuenta. |
| 02. Activos | [Inventarios y dependencias](specs/inventarios-dependencias/spec.md) | Distinguir información de sistemas con responsables y servicios. |
| 03. Proveedores | [Inventarios y dependencias](specs/inventarios-dependencias/spec.md) | Vigencias de contratos independientes por empresa. |
| 04. Clientes e integraciones | [Inventarios y dependencias](specs/inventarios-dependencias/spec.md) | Consultar datos, operaciones y permisos por integración. |
| 05. ISO 27001 | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Diferenciar requisitos y Anexo A y conservar edición histórica. |
| 06. ISO 27002 | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Mostrar orientación sin duplicar controles evaluados. |
| 07. CIS Controls | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Registrar edición y grupo y mostrar salvaguardas excluidas. |
| 08. CIS Benchmarks | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Cargar pruebas y distinguir sus cuatro estados. |
| 09. Madurez inspirada en COBIT | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Radar 0–5 y exclusión de controles no evaluados del promedio. |
| 10. RACI | [Organización y accesos](specs/organizacion-accesos/spec.md) | Identificar responsabilidades por actividad y recurso. |
| 11. Guardias y escalamiento | [Organización y accesos](specs/organizacion-accesos/spec.md) | Reconstruir quién estaba de guardia en un incidente. |
| 12. Organización | [Organización y accesos](specs/organizacion-accesos/spec.md) | Conservar historia de asignaciones con fechas. |
| 13. Alcance del SGSI | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Aplicabilidad corporativa y exclusiones por entidad, servicio y período. |
| 14. Dependencias | [Inventarios y dependencias](specs/inventarios-dependencias/spec.md) | Recorrer relaciones e identificar impactos. |
| 15. Permisos y solicitudes | [Organización y accesos](specs/organizacion-accesos/spec.md) | Restringir por rol, acción y ámbito; verificar concesiones externas. |
| 16. Matriz de riesgos | [Riesgos y acciones](specs/riesgos-acciones/spec.md) | Conservar evaluación residual histórica ante evidencia vencida. |
| 17. Tratamiento de riesgos | [Riesgos y acciones](specs/riesgos-acciones/spec.md) | Mantener acción compartida y evaluar su efecto por riesgo. |
| 18. Debida diligencia | [Debida diligencia](specs/debida-diligencia/spec.md) | Preparar paquete autorizado sin marcarlo como enviado al generarlo. |
| 19. Declaración de aplicabilidad | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Decisión y justificación por alcance vinculadas a obligaciones. |
| 20. Matriz legal y regulatoria | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Vista de obligaciones con filtros y vínculo con la SoA. |
| 21. Correspondencia de controles | [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md) | Reutilizar evidencia solo con período y alcance suficientes. |
| 22. Ciclo documental | [Documentos y evidencias](specs/documentos-evidencias/spec.md) | Preservar versión que sustentó una evaluación. |
| 23. Solicitudes y revisión de evidencias | [Documentos y evidencias](specs/documentos-evidencias/spec.md) | Revisión parcial, segregación configurable y prórrogas auditadas. |
| 24. Toma de conocimiento | [Documentos y evidencias](specs/documentos-evidencias/spec.md) | Inicio individual del plazo solo con versión publicada, vigente y accesible. |
| 25. Incidentes | [Incidentes y auditorías](specs/incidentes-auditorias/spec.md) | Vincular riesgos, respaldo y respuesta al incidente. |
| 26. Auditorías | [Incidentes y auditorías](specs/incidentes-auditorias/spec.md) | Auditor externo individual de solo lectura limitado por alcance y tiempo. |
| 27. Planes de acción | [Riesgos y acciones](specs/riesgos-acciones/spec.md) | Acción multiorigen conserva vínculos, responsable y plazo. |
| 28. Panel ejecutivo | [Dirección e indicadores](specs/direccion-indicadores/spec.md) | Filtros y detalle autorizado con indicadores trazables. |

Procesos transversales: [comité y suplencias](specs/comite-suplencias/spec.md), [comunicaciones y búsqueda](specs/comunicaciones-busqueda/spec.md), [Excel](specs/intercambio-excel/spec.md), [integridad y operación](specs/integridad-operacion/spec.md) y [seguridad de la aplicación](specs/seguridad-aplicacion/spec.md). La función 29 es una evolución futura, como indican las fuentes.
