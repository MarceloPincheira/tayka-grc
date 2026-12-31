# Revisión documental, auditoría y dirección

Para preparar la reunión, sigue los pasos para [conservar un corte y emitir el informe](manual/09-gobierno.md#conservar-un-corte-y-emitir-el-informe). Después puedes [comprobar y cerrar los compromisos](manual/09-gobierno.md#cerrar-un-compromiso-de-dirección).

Los criterios están en [revisión documental](../openspec/changes/roadmap-sgsi/specs/revision-documental/spec.md), [preparación de auditoría](../openspec/changes/roadmap-sgsi/specs/preparacion-auditoria/spec.md) y [revisión por la dirección](../openspec/changes/roadmap-sgsi/specs/revision-direccion/spec.md). Las dos vistas funcionan sin asistencia automática.

## Revisar una versión

En [Biblioteca → Documentos](http://localhost:8080/evidencias?view=documentos), elige **Ver versión** y abre **Aprobaciones e impacto**. Los avisos de revisión abren esta sección en la versión correspondiente.

- **Aprobaciones** muestra los votos registrados. El oficial puede definir cuántos se requieren y si el autor puede votar. La regla se aplica por tipo de documento y empresa administradora. La primera aprobación fija la regla para la versión. Registra tu voto con las acciones de decisión del modal. Cuando se alcanza el umbral, la versión queda lista para publicar.
- **Revisión periódica** permite asignar responsable, fecha e intervalo. El responsable puede registrar su conclusión y programar la siguiente fecha. El sistema avisa desde siete días antes del vencimiento y permite revisar la vigencia en el mismo modal.
- Para una **distribución dirigida**, el oficial confirma quién debe leer la versión según su empresa, área y cargo. El plazo de cada lectura considera la publicación, la vigencia, el acceso y la pertenencia.
- En **Impacto de la modificación** consulta los controles, riesgos y obligaciones vinculados. Si gestionas el documento, indica quién revisará cada referencia y por qué.

## Comprobar una descarga

En **Biblioteca → Documentos → Ver versión**, abre **Huellas SHA-256**. También puedes consultar las huellas desde la vista de lectura. Usa **Copiar** junto al valor que corresponde a tu archivo.

| Archivo que quieres comprobar | Referencia que debes comparar |
| --- | --- |
| Archivo subido sin cambios | **Hash del contenido** de la versión. Incluye los metadatos internos del archivo. |
| Documento redactado en Tayka GRC | **Hash del contenido** del Markdown original. Un cambio de presentación puede mantener intacto ese texto. |
| Word o PDF exportado | **Hash del archivo emitido** del formato, fecha y número de emisión que descargaste. Si elegiste ZIP, extrae el archivo y comprueba el Word o PDF interior. |
| Markdown con logo o plantilla | **Hash del archivo emitido** marcado como **Esta sesión**. Cópialo antes de cerrar la ficha. |

Si subes un Word o PDF y descargas el original, usa **Hash del contenido**. Al [usar la transcripción en una nueva versión](gestion-documental.md#transcribir-un-word-o-pdf), las copias que exportes desde ella tendrán sus propias huellas. Puedes exportar tanto el Markdown subido como el redactado en el editor.

Calcula el SHA-256 del archivo local sin volver a guardarlo y compara los 64 caracteres. Si difieren, comprueba que elegiste la versión y el formato correctos antes de volver a descargarlo. Una coincidencia verifica el contenido frente a esa referencia. La aprobación y la firma requieren sus propias comprobaciones.

La tabla en pantalla incluye las huellas históricas a las que tienes acceso. Las nuevas exportaciones con plantilla identifican la fuente de la versión exportada. El hash del archivo final se consulta fuera de él porque insertarlo cambiaría los bytes del propio archivo.

## Preparar una auditoría

En [Auditoría y dirección](http://localhost:8080/revision-direccion), localiza la auditoría por sociedad, país o nombre. La sociedad viene del registro de auditoría. La consulta y las escrituras comprueban los permisos del registro. El lector externo solo puede consultar su expediente designado durante la autorización.

- Ajusta marco, alcance y fecha. **Actualizar diagnóstico** muestra los controles aplicables, los respaldos, las pruebas no conformes y las acciones abiertas. La indicación de vista parcial impide interpretar un subconjunto autorizado como preparación completa.
- Registra la auditoría, sus versiones de evidencia y su lector individual en **Auditorías**. El oficial selecciona entre esos respaldos y autoriza el expediente. El índice identifica marco, control, servicio, versión, fecha y huella. Se vuelve a comprobar cada permiso y vigencia en la consulta y en la descarga del ZIP. Se admite un máximo de 50 versiones y 30 MiB de originales por descarga. Divide el expediente si necesitas más.
- Guarda una lista con nombre, marco, alcance, preguntas, criterios y evidencias esperadas. Repite nombre, marco y alcance para guardar otra revisión. Cada uso elige la versión de plantilla y empieza sin respuestas. En cada punto registra el resultado, la observación y, cuando correspondan, la evidencia y el hallazgo.

## Conservar y comparar cortes

**Conservar corte** guarda los resultados, su alcance, la fecha elegida, el instante de captura, el responsable, la fórmula y las referencias de respaldo. Una consulta posterior vuelve a verificar el acceso y oculta fuentes restringidas. El diagnóstico vivo se actualiza por separado. La fecha se aplica a la vigencia y al historial disponible. Para reconstruir estados anteriores de datos sin historial completo, como el avance de acciones, usa el corte guardado en ese momento.

- Elige un corte y pulsa **Comparar con**. Los cambios de escala, método o alcance se presentan por separado. La cobertura mantiene el denominador corporativo de sociedades aplicables del control. Por ejemplo, pasar de tres a cuatro de cinco da 60 %, 80 % y una diferencia de 20 puntos porcentuales.
- En **Indicadores e informes**, agrega, quita u ordena las métricas. Los objetivos y umbrales se guardan por usuario y sociedad. Los porcentajes tienen meta mínima y los recuentos meta máxima. Consulta la fórmula y los registros visibles del corte. La configuración de presentación se aplica sobre los valores conservados.
- Selecciona la plantilla de auditoría, comité o dirección, versión 1, y emite Word o PDF. La generación es síncrona y utiliza los conversores locales de la biblioteca. Los dos formatos comparten las secciones y las fuentes de la selección. Descarga cada emisión desde su historial. Un corte parcial impide generar o entregar informes completos.
- En **Actas y compromisos**, revisa los acuerdos previos, completa las entradas y confirma las decisiones y recursos. El acta queda cerrada. Una corrección añade una enmienda fechada. Vincula a cada acuerdo de dirección o comité una acción existente. El seguimiento muestra responsable, vencimiento y avance. El cierre exige 100 % de avance y una evidencia vigente vinculada a esa acción.

## Asistencia opcional

En **Asistencia local** autoriza explícitamente los fragmentos de cada envío. El cotejo usa el tipo `revision` con el identificador de versión y otra versión o una `decision` de control de la misma empresa. Para el informe selecciona `corte` con el identificador del corte. La herramienta `sugerir` recibe las referencias de fragmentos ya entregados. Cancelar el envío o perder permisos impide su uso. Cada conclusión se presenta con su fuente. Una conclusión sin fuente queda marcada y no se puede aceptar. Corrige el texto y decide. Solo las conclusiones aceptadas y seleccionadas expresamente se incorporan al solicitar un informe. Las propuestas no crean acuerdos ni alteran los originales.

## Evidencia y límites de validación

| Cobertura | Evidencia | Pendientes de operación |
| --- | --- | --- |
| OWASP A01 y CIS 6 | [Pruebas documentales](../tests/Feature/Review/DocumentReviewTest.php) y [de dirección](../tests/Feature/Review/DirectionTest.php) verifican restricciones de descarga, independencia, permisos por origen, vencimiento y revocación. | Validar matriz de responsabilidades, delegaciones y plazos institucionales. |
| OWASP A08, MITRE ATT&CK T1565.001 y CIS 3 | Cifrado de archivos, borradores y cortes. Prueba de huella alterada, conflicto de revisiones y copia exacta. | Verificar gestión de claves, restauración, rotación, conservación y custodia externa en el despliegue. |
| OWASP A09, MITRE ATT&CK T1530 y CIS 8 | Bitácora de autorización, decisión, descarga e incidencias. Se auditan identificadores y resultados sin copiar textos de revisión. | Verificar alertas de extracción masiva, protección del registro y acceso al almacenamiento real. |
| CIS 16 | [Vitest](../tests/frontend/review.test.ts), [Playwright](../tests/browser/review.spec.ts), Pest y Larastan en contenedores. | Medir tiempos con los volúmenes de producción y revisar plantillas y accesibilidad antes de publicar. |

### Secuencia de pruebas

Se consultaron las especificaciones antes de implementar. El primer ciclo produjo doce pruebas Pest fallidas por rutas y servicio ausentes. Vitest no encontraba la comparación. Las doce pruebas pasaron después de implementar el flujo y controlar el conflicto del borrador. Los dos casos de comparación pasaron con el módulo de interfaz.

El segundo ciclo comprobó fallos en la confirmación de destinatarios, la identificación de la prueba no conforme, la lectura de imágenes de Word y el rechazo de campos ajenos. El vínculo de impacto y la separación de votos entre versiones se comprobaron como regresiones. El tercer ciclo reprodujo cuatro fallos en el arrastre de un acuerdo restringido, el pendiente de quien ya votó, la emisión con conclusiones revisadas y la exclusión de simulaciones privadas en el diagnóstico. Tras corregirlos pasaron los cuatro. Una prueba posterior en Pest detectó que faltaba fijar las cifras y fórmulas originales en el corte. Otra en Vitest detectó que el identificador de período hacía incompatibles dos alcances equivalentes. Se conservaron las mediciones, se cotejó la huella de cada respaldo y se sustituyó el identificador de período por la composición de servicios y sociedades aplicables. Pasaron 23 pruebas de revisión y la prueba de arquitectura de controladores, con 237 aserciones en total, y las tres pruebas de Vitest.

El recorrido del navegador encontró un desbordamiento de la ficha en 390 píxeles. Se corrigieron las columnas y los campos y se repitió en ambos perfiles.

Para repetir las comprobaciones usa la base de pruebas aislada configurada por el proyecto. El comando Pest de revisión crea un disco de pruebas separado por nombre de base.

```sh
docker compose run --rm -T web vendor/bin/pest tests/Feature/Review tests/Unit/ControllerArchitectureTest.php
docker compose run --rm -T node node --run test -- tests/frontend/review.test.ts
docker compose run --rm -T node node --run check
docker compose run --rm -T web vendor/bin/phpstan analyse --memory-limit=1G app/Review tests/Feature/Review
just build
docker compose up -d --wait --force-recreate test-web
docker compose run --rm -T browser node --run e2e -- tests/browser/review.spec.ts --workers=1
```
