# Incorporar y evaluar un SGSI en Tayka GRC

Para importar carpetas, ZIP y tablas XLSX, consulta [Incorporar sin asistente](asistencia-local.md#incorporar-sin-asistente).

Esta guía reúne los cinco flujos de la [propuesta de incorporación y consulta](../openspec/changes/incorporacion-y-consulta-del-sgsi/proposal.md). Para una primera revisión, toma un control compartido por dos sociedades y recorre su alcance, prueba, documentación y riesgo asociado. Usa datos sintéticos en entornos de prueba.

## Recorrido de revisión

| Paso | Dónde empezar | Qué comprobar |
| --- | --- | --- |
| 1. Identificar el perímetro | [Organización → Empresas](alcance-grupo.md#configurar-el-nombre-del-grupo) | El nombre corporativo aparece en Cobertura. Los nombres de las declaraciones y certificados históricos se conservan. |
| 2. Asociar un servicio | [Terceros → Proveedores](alcance-grupo.md#proveedores-y-servicios-compartidos) | Busca la marca y la razón social antes del alta. Un aviso de coincidencia permite revisar posibles duplicados. Define por separado la contratante y las usuarias. Finalizar un uso conserva el resto. |
| 3. Revisar una obligación | [Controles → Matriz legal](auditoria/cumplimiento.md#consulta-de-la-matriz-legal) | El día de consulta determina los alcances visibles. Filtra la vigencia de la obligación por separado. Abre la norma para leer el texto íntegro y volver sin perder la selección. «Sin evidencia visible» puede deberse a los permisos. |
| 4. Conservar los originales | [Biblioteca → Documentos](gestion-documental.md#transcribir-un-word-o-pdf) | Transcribe un DOCX o PDF con texto, corrige una cifra y vuelve a abrir la ficha. Comprueba el historial y descarga el original. Para una fuente Markdown, [reúne la fuente y el Word o PDF emitido](gestion-documental.md#descargar-una-copia) en un ZIP. |
| 5. Probar la medida | [Ficha del control → Implementación](auditoria/cumplimiento.md#medidas-y-pruebas-por-aplicación) | Define procedimiento, cargo, pasos y periodicidad. Registra la prueba de una sociedad con su evidencia autorizada. Otra persona revisa el registro. La otra sociedad mantiene su propio vencimiento y resultado. |
| 6. Evaluar el riesgo | [Riesgos → Ciclos de evaluación](riesgos-y-diligencia.md#organizar-un-ciclo-de-evaluación) | Selecciona empresa, método y escenarios. Compara el inherente y el residual, completa las evaluaciones pendientes, justifica el tratamiento y comprueba el informe de cierre. |
| 7. Comprobar el resumen | [Resumen → Matriz de riesgos](auditoria/panel.md#comparar-las-matrices-de-riesgo) | Alterna las fases, elige una escala compatible y abre un contador. Comprueba qué falta evaluar y la fecha del último respaldo. |

### Cómo interpretar los resultados

- Si un control está implementado en todas las sociedades aplicables y falta verificar una, el grupo conserva la verificación pendiente. La cifra de implementación y el estado de verificación responden a preguntas distintas.
- Aprobar el registro de una prueba con un paso incumplido conserva el resultado **No conforme**. El registro no cambia automáticamente la madurez ni recalcula un riesgo.
- En un ciclo, **Aceptar** registra una propuesta de tratamiento. La decisión formal sigue el circuito de aprobación del riesgo. Cierra el ciclo cuando el informe ya represente el corte deseado. Las evaluaciones posteriores quedan fuera de ese informe.
- El panel identifica como crítico un valor que alcanza el umbral configurado para la consulta. El ciclo indica que se superó el apetito cuando el valor es estrictamente mayor que su propio umbral. Con un residual de 10/25 y ambos umbrales al 40 %, el panel lo incluye y el ciclo lo considera en el límite.
- Si un escenario quedó identificado por una fila de Excel, usa [Corregir título](riesgos-y-diligencia.md#corregir-el-título-de-un-escenario) en la ficha. Se conserva el identificador y la relación con acciones, propietario y evaluaciones.

## Actualizar un entorno local existente

El código PHP se monta desde el directorio de trabajo. Al cambiar de rama, Laravel puede consultar tablas nuevas antes de que se actualicen PostgreSQL y los recursos del navegador. Planifica la actualización sin usuarios editando. Conserva una copia recuperable de PostgreSQL, del almacenamiento privado y de las claves de la instalación en su ubicación segura. Evita subir respaldos al repositorio.

En una instalación ya configurada, desde la raíz del proyecto, revisa las migraciones pendientes y actualiza los componentes de la misma revisión.

```sh
docker compose build web
docker compose run --rm --no-deps web composer install --no-interaction --optimize-autoloader
docker compose run --rm web php artisan migrate:status --pending
docker compose run --rm web php artisan migrate
just build
docker compose up -d --wait --force-recreate web horizon scheduler
docker compose exec -T web php artisan migrate:status --pending
docker compose exec -T web sh -c 'command -v pandoc && command -v pdftotext && command -v prlimit'
```

La [estructura modular](../Tayka-GRC-arquitectura.md#3-organización-del-código) conserva las URL y los nombres de las páginas. Al cambiar entre versiones que mueven clases, Composer debe regenerar el mapa de clases y los procesos persistentes deben leer el código nuevo. Si guardaste rutas en caché, regénéralas para la misma revisión. No purgues la cola de avisos.

La serie de cinco migraciones `2026_12_22_*` añade ciclos y escenarios del ciclo, grupo y servicios de proveedores, medidas y sus pruebas, transcripciones y ejemplares emitidos. Conserva las fichas anteriores y deja sin clasificar los nombres de origen de los proveedores. El procedimiento excluye la carga de ejemplos.

Comprueba que no queden migraciones pendientes y que los tres ejecutables estén disponibles dentro de **web**. Recarga el navegador y verifica Resumen, Organización, Proveedores, Controles, Riesgos, Evidencias y Biblioteca con una sesión autorizada. Si aparece un error 500, revisa primero `just logs web` en privado y contrasta las tablas mencionadas con el estado de las migraciones. Una imagen antigua puede carecer de conversores aunque el código PHP ya esté actualizado.

Para volver al código anterior, conserva las tablas nuevas y las copias emitidas hasta evaluar su exportación o restauración. Una reversión destructiva eliminaría historiales que el código anterior desconoce.

## Validación funcional y de seguridad

La verificación se limita a las capacidades de esta entrega. Los casos prueban permisos, estados, integridad y comportamiento ante fallos. La correspondencia con marcos de seguridad sirve para identificar riesgos y controles pendientes.

| Riesgo y referencia | Control y evidencia reproducible |
| --- | --- |
| Acceso fuera de alcance. [OWASP A01](https://top10.owasp.org/2025/) y [CIS 6](https://www.cisecurity.org/controls/cis-controls-list) | [Sociedades y terceros](../tests/Feature/Workspace/CorporateServicesTest.php), [ciclos](../tests/Feature/Risk/RiskCycleTest.php) y [medidas](../tests/Feature/Compliance/ControlMeasuresTest.php) prueban visibilidad parcial, denegación de lotes ajenos y separación entre ejecución y revisión. |
| Obtención de datos de repositorios. [MITRE ATT&CK T1213](https://attack.mitre.org/techniques/T1213/) y [CIS 3](https://www.cisecurity.org/controls/cis-controls-list) | [Transcripciones](../tests/Feature/Compliance/TranscriptionTest.php) y [ejemplares](../tests/Feature/Compliance/DocumentIssueTest.php) comprueban cifrado, permisos de la versión, retirada de acceso y descargas. Los textos y binarios se mantienen fuera de la bitácora. |
| Contenido activo y fallos de conversión. [OWASP A05 y A10](https://top10.owasp.org/2025/) | [Extracción local](../app/Compliance/Services/ExtractDocumentText.php) por entrada estándar, argumentos fijos, entorno acotado y límites de proceso. [Recorrido de Biblioteca](../tests/browser/ciclo-markdown.spec.ts) con HTML y recursos externos, exportación, nueva carga, corrección y reapertura. |
| Alteración de datos almacenados. [MITRE ATT&CK T1565.001](https://attack.mitre.org/techniques/T1565/001/) y [OWASP A08](https://top10.owasp.org/2025/) | Las versiones se verifican por tamaño y huella. Las correcciones controlan la revisión de partida. Las [pruebas de emisión](../tests/Feature/Compliance/DocumentIssueTest.php) cubren alteraciones, caducidad y separación de ejemplares por estado. |
| Pérdida de trazabilidad. [OWASP A09](https://top10.owasp.org/2025/) y [CIS 8](https://www.cisecurity.org/controls/cis-controls-list) | La bitácora identifica actor, operación y recurso. Los [casos de riesgo](../tests/Feature/Risk/RiskCycleTest.php) revisan el título y el corte histórico. En [cumplimiento](auditoria/cumplimiento.md#biblioteca-y-versión-de-referencia) se detalla la comprobación de emisión simultánea. |

Para reproducir la validación utiliza los [comandos de calidad](../README.md#comprobaciones-locales) con bases de prueba aisladas. `sh bin/review-ux` prepara ejemplos sintéticos en un proyecto independiente. Las pruebas que crean evaluaciones y escenarios necesitan una base nueva si se repite el mismo conjunto en otro dispositivo.

### Comprobaciones de esta entrega

En el entorno local, las consultas a `corporate_groups` y `document_transcriptions` producían errores 500 con el esquema anterior. Tras respaldar PostgreSQL y aplicar las cinco migraciones sin cargar ejemplos, se comprobaron las pantallas con sesión iniciada. Los recuentos de usuarios, empresas, proveedores, activos, riesgos, decisiones de control y versiones documentales se conservaron.

En entornos de prueba pasaron 447 casos de Pest, 188 de Vitest y 168 recorridos generales de Playwright. Con datos sintéticos se completaron otros 12 recorridos de escritorio y 8 de móvil. Siete combinaciones se omiten según el dispositivo o la presencia de ejemplos. También se verificaron Larastan, Pint, los tipos de Vue, la compilación y la restauración en un entorno aislado.

### Límites y decisiones pendientes

- La extracción de PDF conserva la disposición como texto por página. Los escaneos, los diagramas y las tablas complejas requieren cotejo humano. Quedan por definir OCR, vinculación de originales firmados y plazos de retención.
- La búsqueda de proveedores ayuda a identificar coincidencias. Resolver la identidad legal de dos entidades homónimas requiere verificar los antecedentes originales. La criticidad y el resultado del servicio se registran por separado.
- Quedan fuera de esta entrega la conciliación masiva de hojas, los ejercicios de simulación, los portales externos y las decisiones automatizadas. La [propuesta](../openspec/changes/incorporacion-y-consulta-del-sgsi/proposal.md) conserva esos requisitos para planificación.
- Antes de un despliegue productivo, validar volúmenes de extracción y almacenamiento, parches de los conversores, política de retención, alertas de accesos denegados y recuperación de claves y originales. Las pruebas locales no acreditan certificación ni resistencia a carga sostenida.
