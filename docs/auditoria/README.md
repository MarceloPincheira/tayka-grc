# Auditoría integral de Tayka GRC

Se revisaron las **28 funciones** del [alcance original](../../GRC-alcance-funcional.md) con la [arquitectura](../../Tayka-GRC-arquitectura.md) y la [segunda propuesta](../../openspec/changes/auditoria-integral-tayka-grc/proposal.md). La tabla funciona como índice. Cada guía describe el criterio, el recorrido de negocio, los cambios y las restricciones de su revisión. La última columna abre una prueba representativa por función. La cobertura por número no expresa un porcentaje de preparación para producción.

Después de la auditoría se retiró la función 11 del SGSI. El área responsable gestiona las guardias fuera de Tayka GRC. Los resultados de la revisión original se conservan y las pruebas enlazadas para las funciones 11 y 25 reflejan el alcance vigente.

Para reproducir una prueba, consulta las [comprobaciones locales](../../README.md#comprobaciones-locales). Para revisar una entrega, compara la [ejecución de GitHub Actions](https://github.com/MarceloPincheira/tayka-grc/actions/workflows/calidad.yml) con el identificador de la revisión que vas a instalar. Las cifras de este informe corresponden a la auditoría original.

Consulta también la [revisión de cálculos, navegación y orden de tablas](orden-y-revision.md) y el [informe histórico de seguridad de la revisión `3f8e221`](seguridad-3f8e221.md). Los enlaces a líneas de código de ese informe abren la versión examinada.

## Resumen para el responsable

Los problemas de mayor impacto local afectaban a permisos de inventario, reasignaciones, elegibilidad de suplentes, acceso a documentos, recurrencias tras una baja y repetición de entregas confidenciales. Se corrigieron y se añadieron casos de regresión. Las [comprobaciones de seguridad](seguridad.md) identifican los riesgos residuales y responsables propuestos. La [revisión de experiencia](experiencia.md) incluye navegación, teclado, anchos de pantalla y pruebas automáticas. El [ensayo de carga](carga.md) permite repetir la lectura del panel y comprobar que los reintentos de un aviso no generan mensajes duplicados.

## Resultado de la verificación local

El 20 de diciembre de 2026, `sh bin/verify` terminó con código 0 en la revisión `18140ad`. La aplicación pasó Larastan, Pint sobre 176 archivos, TypeScript y la compilación con Vite. El verificador de fuentes aceptó el archivo original y rechazó una copia alterada.

| Comprobación | Resultado observado |
| --- | --- |
| Pest con PostgreSQL aislado | 170 pruebas y 4.585 aserciones |
| Vitest | 34 pruebas en cuatro archivos |
| Playwright con Chromium | 62 casos, 24 de aplicación y 38 del catálogo de diseño, sumando escritorio y móvil |
| Accesibilidad automática | 16 destinos del oficial examinados en cada tamaño y comprobaciones específicas de menú, bandeja e inventario restringido |
| Recuperación | La cola sobrevivió al reinicio y al vaciado de caché. Se cotejaron dos versiones y un único aviso en la base original de prueba y en la restaurada |
| Concurrencia | Dos ejecuciones de 40 lecturas. Un aviso por ejecución pese a los reintentos |

La [verificación posterior a la instalación del catálogo ISO](../catalogo-iso.md) incluye las pruebas de importación y de acceso y los recorridos de consulta de los requisitos y controles.

Los casos anteriores incluyen denegaciones, permisos y verificaciones de documentación. Para comprobar los hallazgos y riesgos pendientes consulta la [matriz de seguridad](seguridad.md).

## Evidencia por función

| Función del alcance | Hallazgo corregido o comportamiento verificado | Guía | Prueba |
| --- | --- | --- | --- |
| 01. Usuarios y cuentas | Traslado, baja, revisión y tareas que necesitan nuevo responsable | [Personas](personas.md) | [Pest](../../tests/Feature/Identity/ContinuityTest.php) |
| 02. Activos | Lectura por tipo, relevo de propietario o custodio y aislamiento | [Inventario](personas.md) | [Pest](../../tests/Feature/Workspace/InventoryAccessTest.php) |
| 03. Proveedores | Relación contrato-servicio, vigencias, relevos y evidencias | [Contratos](personas.md) | [Playwright](../../tests/browser/audit-identity.spec.ts) |
| 04. Clientes e integraciones | API, permisos y dependencias por servicio y filial | [Inventario](personas.md) | [Pest](../../tests/Feature/Workspace/WorkspaceTest.php) |
| 05. ISO 27001 | Separación de requisitos y Anexo A, edición e historial | [Marcos](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 06. ISO 27002 | Orientación vinculada a la edición evaluada | [Marcos](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 07. CIS Controls | IG, salvaguardas incluidas y exclusiones justificadas | [Marcos](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 08. CIS Benchmarks | Validación común de XLSX y rechazo de fórmulas | [Marcos](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 09. Madurez inspirada en COBIT | Escala, brecha, evaluaciones ausentes y evidencia al corte | [Madurez](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 10. Matriz RACI | Cuatro responsabilidades, sustitución y trazabilidad | [Organización](personas.md) | [Pest](../../tests/Feature/Identity/OrganizationTest.php) |
| 11. Guardias y escalamiento | Función retirada. Las antiguas rutas de alta y relevo ya no están disponibles | [Retirada](personas.md) | [Pest](../../tests/Feature/Identity/OrganizationTest.php) |
| 12. Organización | Tres catálogos separados, asignación por empresa y vigencia | [Organización](personas.md) | [Pest](../../tests/Feature/Identity/OrganizationTest.php) |
| 13. Alcance del SGSI | Servicios y cómputo de filiales con filtros | [Alcance](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 14. Dependencias | Impacto, responsables y recorrido de relaciones sin exponer nodos ajenos | [Inventario](personas.md) | [Playwright](../../tests/browser/audit-identity.spec.ts) |
| 15. Permisos y solicitudes | Acción, tipo, objeto, empresa, expiración, comité y verificación | [Accesos](personas.md) | [Pest](../../tests/Feature/Identity/PrivilegeTest.php) |
| 16. Matriz de riesgos | Evaluación residual, historial, simulación y excepciones | [Riesgos](riesgo.md) | [Pest](../../tests/Feature/Risk/RiskTest.php) |
| 17. Plan de tratamiento de riesgos | Control compartido, efectos por riesgo y acciones pendientes | [Tratamiento](riesgo.md) | [Pest](../../tests/Feature/Risk/RiskTest.php) |
| 18. Cuestionarios y entregas a terceros | Repetición desde una entrega con exclusiones y ocultaciones, sin reenvío | [Terceros](riesgo.md) | [Playwright](../../tests/browser/audit-delivery.spec.ts) |
| 19. Declaración de aplicabilidad | Selección de control y alcance, justificación, estado, responsable, evidencia y revisión | [SoA](cumplimiento.md) | [Playwright](../../tests/browser/audit-compliance.spec.ts) |
| 20. Matriz legal y regulatoria | Norma, artículo y obligación con evidencia protegida al editar | [Matriz legal](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 21. Correspondencia entre controles | Equivalencia, respaldo vigente, implementación y verificación separadas | [Cobertura](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/IntegratedTest.php) |
| 22. Ciclo de vida documental | Versiones, vigencia futura, retirada, integridad y permisos de descarga | [Documentos](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 23. Solicitudes y revisión de evidencias | Revisión parcial, prórrogas, pausa y reanudación autorizada | [Evidencias](cumplimiento.md) | [Playwright](../../tests/browser/audit-compliance.spec.ts) |
| 24. Distribución y toma de conocimiento | Plazo desde el acceso efectivo y lectura por versión | [Lectura](cumplimiento.md) | [Pest](../../tests/Feature/Compliance/ComplianceTest.php) |
| 25. Incidentes | Servicio, gravedad, medidas, riesgos y planes vinculados | [Incidentes](riesgo.md) | [Pest](../../tests/Feature/Risk/RiskTest.php) |
| 26. Auditorías | Restricción del auditor de certificación a su expediente y plazo | [Auditorías](riesgo.md) | [Pest](../../tests/Feature/Risk/RiskTest.php) |
| 27. Planes de acción | Orígenes, fechas externas, progreso y evidencias | [Acciones](riesgo.md) | [Pest](../../tests/Feature/Risk/RiskTest.php) |
| 28. Panel ejecutivo | Filtros, corte, fecha de medición, cálculo del umbral y detalle restringido | [Dirección](panel.md) | [Pest](../../tests/Feature/Workspace/WorkspaceTest.php) |

## Flujos transversales y decisiones

- [Comité y suplencias](riesgo.md) cubre actas y copias de acuerdos, referencias revocadas, elegibilidad y decisiones. Sigue aplazado el criterio para el voto de un candidato a suplente que también pertenece al comité. La firma en plataformas externas y la IA siguen en una etapa posterior.
- [Búsqueda, bandeja y comunicaciones](panel.md) cubre el acceso por objeto, notas privadas, recordatorios y enlaces. [Intercambio](../intercambio.md) explica archivos compatibles, cambios por lote, duplicados, rechazos y reversión. El navegador usó datos sintéticos. No se enviaron paquetes a destinatarios reales.
- Se mantienen las decisiones posteriores al documento inicial sobre los tres catálogos, la SoA y la matriz legal. Tras la auditoría, el propietario aportó las dos fuentes autorizadas para la [instalación local de 27001 y 27002](../catalogo-iso.md). Los demás catálogos y el uso en otros entornos requieren verificar las autorizaciones correspondientes.
- En instalaciones anteriores hay que revisar las autorizaciones de inventario sin tipo, los contratos sin vínculo explícito y las programaciones heredadas sin actor verificable. Consultar [operación de inventario](personas.md) y [operación de cumplimiento](cumplimiento.md). Son decisiones por registro que no se pueden inferir automáticamente.

## Qué queda fuera de la validación local

Revisa las [tareas abiertas del proyecto](../../openspec/changes/desarrollo-completo-tayka-grc/tasks.md) antes de autorizar la entrega. La verificación local deja pendientes la infraestructura del destino, los objetivos de recuperación y retención, la operación de alertas, la aceptación de riesgos y las pruebas con usuarios y tecnologías de asistencia. Repite el [procedimiento operativo](../operacion.md) en el entorno elegido.

La [prueba de trazabilidad](../../tests/Unit/AuditTraceabilityTest.php) contrasta títulos y numeración originales y comprueba las referencias locales del informe. La evidencia funcional proviene de las pruebas enlazadas. Tras el [arranque local](../../README.md#primer-arranque-local), ejecuta `sh bin/verify`. La [secuencia completa](../../bin/verify) incluye el ensayo de carga. Para repetir solo ese ensayo, usa `sh bin/verify-load`.
