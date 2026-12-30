# Programa de capacitación

## Alcance y evidencia

Las pruebas usaron archivos y personas sintéticas en bases aisladas. El recorrido de navegador usa dos sesiones distintas. El asistente se ejercitó mediante el protocolo local con un token de prueba y una respuesta de ejemplo. No se enviaron presentaciones a proveedores externos.

| Riesgo y referencia de la [matriz del proyecto](../desarrollo-completo-tayka-grc/seguridad-validacion.md) | Control y evidencia | Pendientes |
| --- | --- | --- |
| Acceso indebido. OWASP A01, MITRE ATT&CK T1078, CIS Controls 6 | [Pruebas de capacitación](../../../tests/Feature/Extension/TrainingProgramTest.php) de gestión, titularidad, vigencia y acceso a versiones retiradas. Las claves de corrección quedan fuera de la respuesta de Inertia. | Revisar periódicamente permisos de gestión y cuentas vinculadas. |
| Manipulación de resultados. OWASP A08, MITRE ATT&CK T1565.001, CIS Controls 8 | El servidor bloquea la campaña durante cada intento, compara versión, calcula la nota y conserva respaldo y bitácora. [Certificados](../../../tests/Feature/Extension/TrainingCertificateTest.php) con comprobación del resultado y la asistencia requerida. | Fijar la retención de evidencias. Una cuenta administrativa con acceso directo al almacenamiento y a la base requiere controles externos adicionales. |
| Exposición de información. OWASP A01, MITRE ATT&CK T1213, CIS Controls 3 | [Prueba de asistencia local](../../../tests/Feature/Assistance/LocalTest.php) con extracción de un PDF real sintético, destino elegido, fragmento concreto y rechazo de otra versión. El enlace del video se abre fuera de la aplicación solo al pulsarlo. | Revisar contenido de las diapositivas y las políticas del proveedor. No se comprueba la disponibilidad ni la reproducción del video. |

## Ciclos comprobados

- Los seis escenarios iniciales fallaron antes de incorporar la consulta de nómina, la presentación, las respuestas, la validación y el tipo de fuente. Después pasaron. Se reprodujeron aparte y corrigieron el acceso a material retirado, la acreditación anticipada y la falta de selección de campaña al abrir la asistencia.
- En Vitest fallaron inicialmente los dos casos de [destinatarios y borradores](../../../tests/frontend/training-program.test.ts) por ausencia de las funciones. Se verificaron la unión de grupos, los duplicados y los formatos inválidos.
- En Playwright faltaba inicialmente la previsualización de la convocatoria. El [recorrido final](../../../tests/browser/training-program.spec.ts) cubre publicación, corrección del borrador, intento fallido, reintento, descarga del certificado y seguimiento del responsable en escritorio y móvil. Se comprobó desbordamiento y accesibilidad automática.
- La regresión incluyó la suite de Pest, TypeScript, Vitest, el conector local, compilación, Larastan y Pint. Los recorridos seleccionados cubrieron también organización, inventario y asistencia local.

## Decisiones de operación

Las personas proceden de asignaciones de Organización. Se añaden incorporaciones posteriores al confirmar la actualización, sin borrar inscripciones históricas. Los requisitos se fijan por campaña. La asistencia acredita la participación en esa campaña. Las preguntas y el resultado se vinculan al material de cada intento. Un nuevo ciclo obligatorio requiere otra campaña. Quedan por acordar frecuencia, criterios de eficacia y plazos de retención. La [guía operativa](../../../docs/ampliaciones.md#organizar-el-plan-anual) detalla el uso.
