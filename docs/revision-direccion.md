# Revisión documental, auditoría y dirección

Los criterios están en [revisión documental](../openspec/changes/roadmap-sgsi/specs/revision-documental/spec.md), [preparación de auditoría](../openspec/changes/roadmap-sgsi/specs/preparacion-auditoria/spec.md) y [revisión por la dirección](../openspec/changes/roadmap-sgsi/specs/revision-direccion/spec.md). Las dos vistas funcionan sin asistencia automática.

## Revisar una versión

1. En **Documentos** crea la versión con su vigencia. Para una política o anexo, elige el plazo de lectura, la sociedad, el área y el cargo que correspondan. En la pestaña [Biblioteca → Revisión documental](http://localhost:8080/revision-documental), busca el título y pulsa **Revisar versión**. El gestor ve su historial. El aprobador ve las versiones en revisión que puede examinar.
2. En **Fuentes de la versión** descarga la fuente inicial, asocia Word, Markdown o PDF y distingue la procedencia. Cada archivo adicional conserva autor, fecha y huella SHA-256. Se rechaza una segunda carga del mismo formato y procedencia. Para el PDF original firmado indica firmante y fecha declarados. Los datos de firma se conservan para cotejo humano, sin validación externa. Las copias emitidas desde Documentos siguen disponibles por separado.
3. Usa **Transcribir en local** para revisar el contenido antes de pasarlo al borrador. Word conserva las tablas recuperables y marca las imágenes en el texto. Para PDF se presenta el texto con columnas y la página renderizada como referencia de la ubicación de tablas, numeración e imágenes. Si falla la recuperación, coteja la zona indicada con la descarga íntegra. Las vistas admiten hasta ocho páginas ilustradas por PDF o doce imágenes PNG/JPEG por Word, de hasta 1 MiB cada una. El texto admite hasta 256 KiB. Una conversión parcial requiere cotejo manual.
4. Para **Comparar versiones**, elige otra edición de la misma ficha. El servidor comprueba ambos permisos antes de leer el contenido. Cada diferencia muestra la sección y las líneas de origen y destino. Los comentarios anclan el número de línea y el fragmento de la fuente. Las respuestas y la resolución quedan con esa versión.
5. Los gestores comparten un borrador en Markdown sobre la versión seleccionada. Espera el mensaje de guardado antes de salir. Si otra sesión lo cambia, copia el texto de la ventana, recupera la revisión del servidor y concilia las diferencias. La revisión anterior no puede sobrescribir la nueva. Para proponer una inserción conserva la línea y agrega texto. Para eliminarla deja la sustitución vacía. Se conserva la decisión individual. Si cambia la revisión, revisa y propone otra vez. **Crear nueva versión en borrador** inicia una edición independiente sin publicar.
6. El oficial configura el número de aprobaciones y la exclusión del autor por empresa y tipo. Antes de guardar, revisa la empresa que aparece en la regla. Es la que administra ese documento y puede diferir de la elegida para los documentos nuevos del grupo. La primera aprobación fija la regla para esa versión y huella. Los votos se registran en el circuito de Documentos. Una versión que alcanza el umbral queda aprobada y todavía requiere publicación. Si no se configuró regla, se conserva el circuito previo de una aprobación.
7. Asigna responsable, fecha e intervalo. El programador ejecuta `revision:avisar` cada hora y avisa de la proximidad desde siete días antes y del atraso una vez por destinatario y vencimiento. Ratificar calcula la próxima fecha a partir del día de revisión. La vigencia documental permanece intacta.
8. Para una distribución dirigida, el oficial revisa y confirma las personas con acceso y pertenencia vigente. Si cambia el conjunto entre la consulta y la confirmación, vuelve a abrir la ficha. El programador comprueba la publicación, vigencia, pertenencia, disponibilidad y lecturas antes de avisar. El plazo individual usa la fecha más tardía entre publicación, inicio de vigencia, acceso y pertenencia. La aprobación conserva su aviso general.
9. En **Impacto de la modificación**, revisa los controles, riesgos y obligaciones vinculados a la fuente actual o a una anterior. Indica el responsable, la necesidad de revisión y el motivo. La evaluación histórica conserva su respaldo.

## Comprobar una descarga

En **Biblioteca → Documentos → Ver versión**, abre **Huellas SHA-256**. También puedes consultar las huellas en la lectura y en **Revisión documental → Fuentes de la versión**. Usa **Copiar** junto al valor que corresponde a tu archivo.

| Archivo que quieres comprobar | Referencia que debes comparar |
| --- | --- |
| Archivo subido sin cambios | **Hash del contenido** de la versión. Incluye los metadatos internos del archivo. |
| Documento redactado en Tayka GRC | **Hash del contenido** del Markdown original. Un cambio de presentación puede mantener intacto ese texto. |
| Word o PDF exportado | **Hash del archivo emitido** del formato, fecha y número de emisión que descargaste. Si elegiste ZIP, extrae el archivo y comprueba el Word o PDF interior. |
| Markdown con logo o plantilla | **Hash del archivo emitido** marcado como **Esta sesión**. Cópialo antes de cerrar la ficha. |
| Adjunto adicional | **Hash del adjunto** en la revisión de esa versión. |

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
docker compose run --rm -T node node_modules/.bin/vitest run tests/frontend/review.test.ts
docker compose run --rm -T node node_modules/.bin/vue-tsc --noEmit
docker compose run --rm -T web vendor/bin/phpstan analyse --memory-limit=1G app/Review tests/Feature/Review
docker compose run --rm -T browser node_modules/.bin/playwright test tests/browser/review.spec.ts
```
