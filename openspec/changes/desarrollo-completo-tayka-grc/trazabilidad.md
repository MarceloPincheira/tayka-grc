# Trazabilidad del alcance funcional

El [alcance funcional](../../../GRC-alcance-funcional.md) identifica las 28 funciones. Cada fila enlaza el requisito de OpenSpec con sus [tareas](tasks.md) y con la prueba que ejercita la regla indicada. El [diseño técnico](../../../Tayka-GRC-arquitectura.md) describe las reglas compartidas de autorización, historial y almacenamiento.

## Verificación local

El 20 de diciembre de 2026 se ejecutó `sh bin/verify` sobre el código de `92fced7` con los manifiestos del hook en el directorio temporal del contenedor. Pasaron **128 pruebas PHP con 3.359 aserciones**, **27 pruebas de interfaz con Vitest** y **50 recorridos Playwright entre escritorio y móvil**. También pasaron Larastan, Pint sobre 148 archivos, la comprobación de TypeScript, la compilación y la prueba del TAR de fuentes. La base PostgreSQL de las pruebas está separada de la instalación local. La comprobación de trazabilidad verifica los enlaces, las tareas y el orden de las 28 funciones. El recorrido integrado también comprueba la clasificación de criticidad con un umbral explícito, sin imponer un corte único a todas las empresas. Las pruebas de archivos usan almacenamiento privado de prueba. Se verificó la [restauración conjunta](../../../bin/verify-recovery) de dos versiones cifradas, una cuenta y una entrega pendiente en un proyecto Compose efímero. Siguen pendientes las comprobaciones con el proveedor elegido.

Para reproducir el recorrido, seguir las [comprobaciones locales](../../../README.md#comprobaciones-locales). La ejecución utilizó PostgreSQL en una base de prueba separada, con almacenamiento privado de prueba.

```sh
docker compose exec -T web vendor/bin/pest --colors=never
```

El [recorrido integrado](../../../tests/Feature/Compliance/IntegratedTest.php) registra el mismo control en Chile y México, presenta y aprueba evidencia por filial, evalúa un riesgo y vincula su tratamiento. Cuando vence el respaldo mexicano, Chile conserva su verificación, el grupo mantiene el 100 % de implementación y el panel conserva el residual de 15 y su fecha. Una cuenta limitada a Chile conserva el denominador de dos empresas y solo accede a su detalle. La prueba también comprueba el vencimiento del permiso.

## Funciones y pruebas de aceptación

| Función | Requisito | Tareas | Escenario comprobado y prueba |
| --- | --- | --- | --- |
| 01. Usuarios y cuentas | [Personas y cuentas][org] | 2.1, 2.4, 2.5 | [Traslado, baja global, autoría y tareas pendientes][organizacion]. [TOTP, recuperación y cierre de sesiones][autenticacion]. |
| 02. Activos | [Inventario de activos][inventario] | 4.1 | [Activo de información, sistema, responsables, servicio y límites de filial][espacio]. |
| 03. Proveedores | [Proveedores y contratos][inventario] | 4.2 | [Terminar un contrato conserva la vigencia del mismo proveedor en otra empresa][espacio]. |
| 04. Clientes e integraciones | [Integraciones por servicio][inventario] | 4.3 | [Vínculo entre sistema, servicio, cliente y permisos de integración con separación de empresas][espacio]. |
| 05. ISO 27001 | [Catálogos y ediciones][marcos] | 5.1 | [Separación de requisitos y Anexo A. Una evaluación conserva su edición tras añadir otra][cumplimiento]. |
| 06. ISO 27002 | [Orientación por control][marcos] | 5.2, 6.1 | [Orientación, medida, responsable y versión de respaldo sin duplicar el control][cumplimiento]. |
| 07. CIS Controls | [Salvaguardas por alcance][marcos] | 5.3 | [Edición, grupo y progreso solo sobre las salvaguardas seleccionadas con exclusiones justificadas][cumplimiento]. |
| 08. CIS Benchmarks | [Pruebas de configuración][marcos] | 5.4, 11.6 | [Carga manual y clasificación en cuatro estados][cumplimiento]. [Validación del libro y rechazo de fórmulas][excel]. |
| 09. Madurez inspirada en COBIT | [Madurez por control][marcos] | 5.5 | [Niveles entre 0 y 5, brecha, justificación, evidencia y promedio sin controles pendientes][cumplimiento]. [Radar y tabla de datos][navegador-cumplimiento]. |
| 10. Matriz RACI | [RACI por cargo][org] | 4.5 | [Cuatro responsabilidades diferenciadas en una actividad del proveedor][organizacion]. |
| 11. Guardias y escalamiento | [Retirada por decisión del propietario][org] | 4.6 | [Rutas retiradas y conservación de turnos previos][organizacion]. [Incidente independiente de los turnos][riesgos]. |
| 12. Organización | [Asignaciones con vigencia][org] | 2.2, 2.3 | [Catálogos separados, asignación por empresa, cambio de titular y cierre de vigencias][organizacion]. |
| 13. Alcance del SGSI | [Aplicabilidad corporativa][marcos] | 5.6, 5.10 | [Control único con procesos, partes interesadas, necesidades, servicio, período y exclusión motivada][cumplimiento]. |
| 14. Dependencias | [Recorrido de dependencias][inventario] | 4.4 | [Cadena de impactos con causa y terminación incluso cuando hay ciclos][espacio]. |
| 15. Permisos y solicitudes | [Permisos, arranque y concesiones][org] | 2.6–2.9, 8.7, 9.5 | [Privilegio por acción y alcance, comité, Slack pendiente y caducidad][permisos]. [Recuperación de arranque][autenticacion]. [Búsqueda restringida][espacio]. |
| 16. Matriz de riesgos | [Evaluaciones y excepciones][riesgo] | 7.1–7.3, 8.7 | [Escala, historial, simulación aislada y excepciones sin renovación automática][riesgos]. [Conservación del residual tras vencer evidencia][integrada]. |
| 17. Tratamiento de riesgos | [Acciones y efectos][riesgo] | 7.4, 7.5 | [Una acción para dos riesgos con efecto independiente y trazabilidad del hallazgo de origen][riesgos]. |
| 18. Debida diligencia | [Cuestionarios y entregas][diligencia] | 10.1–10.7 | [Comparación, discrepancias, distribución, biblioteca, paquete filtrado, confirmación de envío y compromisos externos][cuestionarios]. |
| 19. Declaración de aplicabilidad | [Campos acordados de la SoA][marcos] | 5.7, 5.8 | [Control, alcance, decisión, justificación, implementación, responsable, evidencia y fecha de revisión][cumplimiento]. |
| 20. Matriz legal y regulatoria | [Campos de la matriz legal][marcos] | 5.7, 5.8 | [Norma, artículo, obligación, vigencia, estado y vínculo con la SoA. Filtros por país, empresa y alcance][cumplimiento]. |
| 21. Correspondencia de controles | [Correspondencias y cobertura][marcos] | 5.9, 5.10, 6.6 | [Reutilización exige correspondencia, período, servicio y filial. Cuatro de cinco empresas conservan el 80 % al filtrar][cumplimiento]. |
| 22. Ciclo de vida documental | [Versiones y aprobaciones][documentos] | 3.2, 3.3, 6.1 | [Aprobación por tipo, acceso restringido al historial y vínculo inalterado tras una corrección][cumplimiento]. |
| 23. Solicitudes y revisión de evidencias | [Revisión, segregación y prórrogas][documentos] | 6.2–6.6 | [Recurrencia, ocho aprobaciones de diez, suplencia, promesas, prórrogas y avisos sin duplicar][cumplimiento]. [Verificación por filial][integrada]. |
| 24. Distribución y toma de conocimiento | [Lecturas por versión][documentos] | 6.7, 6.8 | [Aviso al aprobar, acceso tardío, empresa, área y cargo, vigencia futura y constancia de una persona sin cuenta][cumplimiento]. |
| 25. Incidentes | [Incidente y respuesta][incidentes] | 7.6 | [Incidente con riesgo, evidencia y medida de respuesta][riesgos]. |
| 26. Auditorías | [Hallazgos y certificación][incidentes] | 7.7, 7.8 | [Alcance individual, lectura temporal y revocación del auditor][riesgos]. [Bloqueo de privilegios funcionales][permisos]. |
| 27. Planes de acción | [Acción compartida][riesgo] | 7.4–7.7, 8.3, 10.7 | [Hallazgo de origen, efecto por riesgo, avance y evidencia de cierre][riesgos]. [Fechas de compromiso independientes por destinatario][cuestionarios]. |
| 28. Panel ejecutivo | [Indicadores y detalle autorizado][direccion] | 12.1–12.5 | [Filtros, objetivos, evolución y plazos externos][espacio]. [Cobertura de grupo, riesgo histórico y restricciones de detalle][integrada]. |

## Procesos compartidos

| Capacidad | Tareas | Evidencia y límites |
| --- | --- | --- |
| [Integridad y operación](specs/integridad-operacion/spec.md) | 3.1–3.6 | [Reversión si falla la bitácora, avisos después de confirmar la transacción, reintento, Horizon y control de concurrencia][operacion]. [Carga interrumpida, conciliación de huérfanos, cifrado y alteración de contenido][cumplimiento]. [Revalidación antes de descargar Excel][excel]. |
| [Comité y suplencias](specs/comite-suplencias/spec.md) | 8.1–8.7 | [Agenda, votaciones, firmas de acta, enmiendas y delegaciones][comite]. [Privilegios del oficial][permisos] y [excepciones][riesgos]. El cómputo del voto del candidato integrante sigue aplazado. Se prueba que el sistema mantiene el caso pendiente. |
| [Comunicaciones y búsqueda](specs/comunicaciones-busqueda/spec.md) | 9.1–9.5 | [Bandeja individual y reintentos][operacion]. [Vigencia de los avisos y revocación](../../../tests/Feature/Support/NoticeVisibilityTest.php). [Historial de chat, notas privadas, enlace de Slack, recordatorio y búsqueda autorizada][espacio]. La prueba de enlaces no contacta con un espacio de trabajo externo. |
| [Intercambio Excel](specs/intercambio-excel/spec.md) | 11.1–11.6 | [Mapeo, agrupación y vínculos, coincidencias débiles, correcciones, carga parcial, actualización incremental y reversión protegida][excel]. |
| [Seguridad de la aplicación](specs/seguridad-aplicacion/spec.md) | 14.1–14.6 | La [matriz de validación](seguridad-validacion.md) distingue las comprobaciones de OWASP, ATT&CK y CIS, sus evidencias y los riesgos pendientes. El catálogo de salvaguardas de la función 07 se gestiona por separado. |

## Alcance de la revisión

- Los recorridos de [autenticación](../../../tests/browser/login.spec.ts), [cumplimiento][navegador-cumplimiento], [riesgos y diligencia](../../../tests/browser/risk.spec.ts), [Excel](../../../tests/browser/exchange.spec.ts) y [espacio de trabajo](../../../tests/browser/workspace.spec.ts) se ejecutan sobre una red aislada. Las pruebas de la guía visual `/diseno` solo ejercitan sus ejemplos.
- El ensayo local cubre una restauración aislada y el reintento de la entrega. Siguen pendientes los objetivos de operación, el despliegue y la recuperación sobre la infraestructura elegida. Los resultados locales de aplicación no acreditan esas pruebas sobre infraestructura de destino.
- La lectura delegada de la función 29 se verifica en el [cambio del conector MCP](../conector-mcp-consultas/validacion.md) y conserva el alcance de las funciones 01–28.

[org]: specs/organizacion-accesos/spec.md
[inventario]: specs/inventarios-dependencias/spec.md
[marcos]: specs/marcos-cumplimiento/spec.md
[riesgo]: specs/riesgos-acciones/spec.md
[diligencia]: specs/debida-diligencia/spec.md
[documentos]: specs/documentos-evidencias/spec.md
[incidentes]: specs/incidentes-auditorias/spec.md
[direccion]: specs/direccion-indicadores/spec.md
[organizacion]: ../../../tests/Feature/Identity/OrganizationTest.php
[autenticacion]: ../../../tests/Feature/Identity/AuthenticationTest.php
[permisos]: ../../../tests/Feature/Identity/PrivilegeTest.php
[espacio]: ../../../tests/Feature/Workspace/WorkspaceTest.php
[cumplimiento]: ../../../tests/Feature/Compliance/ComplianceTest.php
[integrada]: ../../../tests/Feature/Compliance/IntegratedTest.php
[riesgos]: ../../../tests/Feature/Risk/RiskTest.php
[comite]: ../../../tests/Feature/Risk/CommitteeTest.php
[cuestionarios]: ../../../tests/Feature/Diligence/QuestionnaireTest.php
[excel]: ../../../tests/Feature/Exchange/ExchangeTest.php
[operacion]: ../../../tests/Feature/Support/OperationsTest.php
[navegador-cumplimiento]: ../../../tests/browser/compliance.spec.ts
