# Evidencia de validación

## Alcance y resultados

Las rutas de certificado HTML y PDF requieren una sesión y comprueban de nuevo el acceso a la campaña y a la asignación. La fecha procede del logro registrado en el servidor. En campañas con evaluación se exige un intento marcado como aprobado, con nota dentro del rango exigido y material de la campaña, obtenido a más tardar en esa fecha. Si se exige asistencia, se comprueban la fecha y la referencia de la evidencia.

- Primer ciclo TDD en `TrainingCertificateTest.php`. Cuatro fallos comprobados. El PDF devolvía 404 y el HTML se entregaba incluso con una fecha de logro sin requisitos cumplidos. Tras la implementación pasaron los cuatro casos y sus 64 aserciones.
- Segundo ciclo TDD tras la inspección visual con datos sintéticos. En el PDF, el bloque de texto con nombres de 255 caracteres alcanzaba 524,483 puntos y el pie comenzaba en 502,992. Se ajustaron los tamaños y márgenes. Se verificaron las coordenadas del texto con Poppler y se revisaron imágenes rasterizadas de la página A4 horizontal con nombres normales y extremos.
- Regresión adicional de nota inferior al mínimo y material ajeno. Las pruebas de `tests/Feature/Extension`, `ControllerArchitectureTest` y `ModuleStructureTest` pasaron en contenedor con PostgreSQL aislado, 42 casos y 1133 aserciones.
- Pint sobre archivos propios y rutas, Larastan sobre las tres clases nuevas y validación estricta de los cambios de OpenSpec.

## Controles revisados y límites

| Riesgo | Evidencia |
| --- | --- |
| Acceso indebido · OWASP A01, MITRE ATT&CK T1078, CIS 6 | Las pruebas deniegan otra persona, cuenta sin acceso, asignación de otra campaña y relación de empleo vencida. Se comprueban la descarga privada y la ausencia de material, evidencias y nombres ajenos. |
| Manipulación · OWASP A08, MITRE ATT&CK T1565, CIS 16 | Se comprueban registros incompletos e inconsistentes, contenido escapado, revisión posterior del material y fecha original del logro. El generador desactiva scripts y carga de recursos externos. |
| Trazabilidad · OWASP A09, CIS 8 | Las pruebas comprueban el actor, la asignación y el formato en la bitácora. Las solicitudes rechazadas no generan eventos de emisión. |

La referencia CAP incluye los identificadores de campaña y asignación para cotejo por personas autorizadas en el sistema. La emisión utiliza los nombres vigentes y los registros de evidencia. No verifica los bytes de los respaldos ni firma el certificado. Quedan fuera la custodia independiente de la base y la validación pública del archivo.

## Validación de las huellas

- En el ciclo de huellas, seis casos fallaron inicialmente por ausencia de SHA-256 o de la ruta de verificación. Tras implementar la consulta, las ocho pruebas del certificado pasaron con 152 aserciones. Incluyen cotejo entre formatos, nombres largos, emisión previa, bytes modificados, permisos revocados, identidad indicada por el cliente y ausencia de archivos adjuntos.
- El ciclo de interfaz comenzó con el módulo de verificación ausente en Vitest y una referencia sin enlace al PDF en Playwright. Se comprobó la huella local frente a un cálculo independiente, el envío exclusivo del hash, la denegación y el rechazo de respuestas mal formadas. En escritorio y móvil se descargó un PDF desde la referencia, se obtuvo una coincidencia y al alterar los bytes se eliminó el resultado positivo.
- La inspección visual confirmó una página A4 horizontal con fecha, referencia y huella completa. La ficha mostró la misma huella de datos y validó el PDF de prueba.
- OWASP A01 y A08, MITRE ATT&CK T1078 y T1565.001, CIS 3, 6 y 8. La comprobación aplica los permisos y requisitos de la descarga, limita el cotejo a emisiones de PDF de la inscripción y depende de la integridad y conservación de la bitácora. Las copias emitidas antes de registrar la huella del archivo requieren una nueva descarga.
