# Verificación de la matriz legal y de los controles de grupo

## Comportamiento comprobado

Se registra una obligación por sociedad sin generar decisiones ni copiar respaldos de otra empresa. El conjunto se recupera al editar, aunque haya filtros. La retirada conserva el identificador y el respaldo. Las incorporaciones posteriores al grupo no cambian automáticamente la selección guardada.

En Aplicabilidad se ofrecen los destinos pendientes de un servicio declarado, con independencia de la fecha del informe. Solicitudes de evidencia, medidas y madurez agrupan por control y permiten ajustar los destinos elegibles. Se mantienen las relaciones ya fijadas al editar. Los contratos de proveedores, el riesgo de una empresa y los filtros de lectura siguen teniendo su propia selección.

## Pruebas antes de implementar

- Pest reprodujo tres fallos en la selección, edición y autorización legal. Las entradas ambiguas ya se rechazaban. Otra prueba reprodujo la omisión de una norma directa al consultar por servicio.
- Las pruebas de consulta asistida, exportación, importación, impacto documental y responsabilidades fallaron antes de adaptar las consultas. Se verificó además el aislamiento de la exportación histórica.
- Vitest reprodujo dos fallos de búsqueda e inicialización de la matriz y cinco de agrupación de controles. Las pruebas de Aplicabilidad fallaron al restringir las sociedades de una decisión. También se reprodujo la reaparición de empresas con decisiones ocultas por la fecha.
- Playwright comprobó que el botón para guardar quedaba fuera de la vista en ambos tamaños. Al fijar las acciones, se comprueba también que la última casilla se puede activar con el teclado sin quedar tapada.

## Regresión

Pest completó 620 pruebas y 14 361 aserciones de Cumplimiento, Asistencia, Intercambio, Identidad y Revisión. El archivo de pruebas de la matriz se volvió a ejecutar con siete casos y 109 aserciones, incluida una comprobación posterior de la preselección del SGSI compartido. La comprobación de un permiso de escritura aislado también fue de regresión. Vitest completó 476 pruebas. Pasaron el análisis de tipos y la compilación. Vite advierte de un paquete por encima de 500 kB.

Playwright pasó los 25 recorridos de la selección en escritorio y móvil, con una base de datos de prueba recién creada. Se comprobó la cadena de 2741 eventos contra el comprobante anterior al recorrido. Pasaron también las 15 pruebas de Node del conector, el formato de los 784 archivos PHP y Larastan. La generación del manual comprobó 11 capítulos, 108 apartados y 49 enlaces.

## Seguridad y límites

| Referencia | Evidencia y alcance |
| --- | --- |
| OWASP Top 10, control de acceso | LegalCompaniesTest de Cumplimiento comprueba destinos manipulados, edición parcial, permisos y respaldo ajeno. GroupServiceTest cubre sociedades fuera de declaración y conflictos. |
| OWASP Top 10, inyección | DTO con listas de enteros distintos, validación de fechas, filtros parametrizados y selección explícita de atributos. |
| MITRE ATT&CK T1213, recopilación desde repositorios | LegalCompaniesTest de Asistencia valida que la lectura de controles por sí sola no da acceso a datos de normas en las consultas ni en las exportaciones. |
| CIS Controls 3, 6, 8 y 16 | Respaldo por empresa, control de acceso en el servidor, auditoría transaccional y regresión de lectura y escritura. |

Estas comprobaciones cubren las rutas modificadas con datos sintéticos. Quedan fuera las pruebas de intrusión, la revisión con tecnología asistiva en dispositivos físicos y la migración de instalaciones anteriores. El servidor local conservó su versión y sus datos.
