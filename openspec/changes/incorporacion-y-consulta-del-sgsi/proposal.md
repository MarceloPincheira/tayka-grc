# Proposal

**Tayka GRC · Incorporar un SGSI existente y consultar su estado**

## Why

Una misma revisión puede llegar en Word y PDF firmado, con fechas contradictorias en la planilla de seguimiento. Registrar diferencias en notas extensas y completar campos con supuestos dificulta saber qué declara la fuente y qué ha verificado el grupo.

## What Changes

### Comparación con OpenGRC y decisiones de producto

Se revisaron la documentación funcional, la demostración y el [repositorio público en la revisión 67b251f](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/README.md). La lectura del código y de sus pruebas es estática. La documentación de [gestión de riesgos](https://docs.opengrc.com/features/risk-management/) describe el registro. El [asistente de evaluación](https://docs.opengrc.com/enterprise/risk-assessor/) del video pertenece a Enterprise. Usamos los flujos como referencia y conservamos el modelo de permisos, los métodos y los componentes de Tayka GRC.

| Qué se observa | Aplicación en Tayka GRC |
| --- | --- |
| [Perfil de la organización, 0:28](https://www.youtube.com/watch?v=0wMfYT6Ot-I&t=28s) y [selección de escenarios, 2:17](https://www.youtube.com/watch?v=0wMfYT6Ot-I&t=137s). El asistente propone riesgos y permite elegirlos. | Para un SGSI en operación, comenzar con los escenarios existentes filtrados por sociedad y método. Para un SGSI nuevo, proponer en una etapa posterior una biblioteca curada por procesos, activos, tipo de datos y amenazas. Explicar coincidencias y confirmar antes de crear. |
| [Selección del método, 3:06](https://www.youtube.com/watch?v=0wMfYT6Ot-I&t=186s) y [revisión, 3:19](https://www.youtube.com/watch?v=0wMfYT6Ot-I&t=199s). La alternativa manual sigue disponible. | Separar alcance, evaluación y revisión. Reanudar sin perder lo evaluado. Mantener cálculo determinista y responsable humano. No enviar antecedentes del SGSI a un modelo. |
| [Matrices y detalle, 3:42](https://www.youtube.com/watch?v=0wMfYT6Ot-I&t=222s) e [informe, 4:05](https://www.youtube.com/watch?v=0wMfYT6Ot-I&t=245s). El [listado público](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Filament/Resources/RiskResource/Pages/ListRisks.php#L24-L63) enlaza las celdas con filtros. | Mostrar inherente y residual juntos con el mismo alcance. Desde una celda llegar a los escenarios. Imprimir resultados, criterios, argumentos y pendientes al corte. Mantener las simulaciones privadas fuera del informe. |
| [Medidas](https://docs.opengrc.com/foundations/implementations/) con procedimiento, responsable y efectividad vinculadas a [varios recursos](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Models/Implementation.php#L86-L134). Las [pruebas de listas](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/tests/Feature/ChecklistTest.php#L145-L208) distinguen completar y aprobar. | Describir una medida una vez. Registrar por separado dónde opera, en qué fecha se probó y con qué respaldo. Mostrar «Sin evaluar» mientras falte la prueba. |
| [Proveedores](https://docs.opengrc.com/features/vendor-management/) y [aplicaciones](https://docs.opengrc.com/features/applications/). El [modelo de proveedor](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Models/Vendor.php#L21-L75) vincula aplicaciones, encuestas y documentos a un nombre. | Introducir razón social y nombre comercial, diferenciar contratante y usuarias por servicio. Una aplicación interna puede carecer de proveedor externo. La pertenencia a un grupo no determina su alcance certificado. |
| [Políticas](https://docs.opengrc.com/features/policies/) y [vínculos entre medidas, controles y riesgos](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Models/Policy.php#L154-L181). El [exportador de auditoría](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Jobs/ExportAuditEvidenceJob.php#L141-L163) trata de forma distinta imágenes, PDF y otros originales. | Conservar original y representaciones de consulta por versión. La transcripción cotejable a Markdown es una decisión propia. Una vista derivada no acredita la firma ni concede permisos adicionales. |
| [Asistente de importación](https://docs.opengrc.com/data-manager/import/) y [exportación con relaciones](https://docs.opengrc.com/data-manager/export/). | Extender la simulación de Excel. Separar celdas, nombres e identificadores antes de escribir. Mostrar conflictos y proteger relaciones ya confirmadas. |

#### Comprobaciones que cambian el diseño

1. **Coherencia del puntaje.** El [cálculo público](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Enums/RiskLevel.php#L48-L75) multiplica los ejes. La [etiqueta del PDF](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/resources/views/reports/risk-report.blade.php#L354-L368) redondea su media. Con 4 y 3 el primero da 12, moderado en esa escala, y la segunda da 4, alto. En Tayka GRC una sola regla por método y corte debe alimentar color, orden, etiqueta e informe. Conservar precisión y documentar diferencias de redondeo en la migración.
2. **Identidad.** El [importador](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/Modules/DataManager/app/Services/ImportService.php#L373-L410) busca primero código, correo o nombre y después ID. Si el ID autorizado y el nombre apuntan a destinos distintos, bloquear esa fila y mostrar ambas referencias autorizadas. Nunca fusionar por marca ni renumerar por posición.
3. **Criticidad y resultado.** El [cálculo por tercero](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Services/VendorRiskScoringService.php#L206-L229) toma la última encuesta puntuada. Las [pruebas de ponderaciones](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/tests/Feature/VendorAssessmentScoringTest.php#L100-L132) distinguen falta de base y puntaje numérico. Conservar criticidad de negocio, cobertura de respuesta y resultado por servicio y sociedad. «Sin información», «No aplica» y cero son distintos. Recibir un archivo no acredita su vigencia.
4. **Evidencia de auditoría.** La [lista de solicitudes](https://docs.opengrc.com/foundations/audits/#information-request-lists-irls) puede vincular varios controles. Al [actualizar una solicitud importada](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Filament/Resources/AuditResource/Pages/ImportIrl.php#L352-L406) hay que cotejar también los vínculos. Una [respuesta entregada](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/tests/Feature/SubmitDataRequestResponseTest.php#L50-L79) todavía exige revisión independiente.

### Entregas y límites

**Entrega en la rama de trabajo.** La [guía de incorporación y evaluación](../../../docs/incorporacion-y-evaluacion-sgsi.md) recoge los recorridos, el despliegue y los límites verificados. Las cinco especificaciones de este cambio definen el alcance de la entrega. Las prioridades posteriores sirven para planificar el trabajo pendiente.

- **Organización y proveedores.** Definir el nombre actual en Organización y sugerirlo para declaraciones nuevas. Conservar las anteriores. Permitir consultar por marca o razón social, mantener denominaciones pendientes y ver una sola ficha con servicios desplegables. Si una sociedad contrata para ocho y dos usan además otro servicio, finalizar una relación deja las otras intactas. Un acceso parcial no revela otras sociedades ni sus totales.
- **Ciclos de riesgo.** Crear el ciclo por sociedad, período, método y criterio de apetito. Conservar la autoría y los responsables de los escenarios. Seleccionar escenarios sin clonarlos. Revisar uno a uno, justificar el tratamiento y volver a los pendientes. El cierre conserva los resultados del período. Para activos se mantiene la cuadrícula 4 × 4 y el máximo de 80. Para procesos, 5 × 5 y 25. Conservar la escala de los registros simples. Comparar solo evaluaciones compatibles y mostrar cuántas faltan. La decisión de aceptar un riesgo sigue su circuito formal.
- **Medidas y pruebas.** Reutilizar la descripción de una medida. Separar la ejecución de la verificación. La evidencia de una sociedad no verifica automáticamente otra. El historial y los vencimientos permiten priorizar la siguiente revisión.
- **Matriz legal y tablas.** Buscar obligaciones, distinguir vigencia de alcance y obligación, consultar el detalle íntegro y conservar acciones y estados legibles en pantallas estrechas.
- **Representaciones documentales.** Generar Markdown localmente a partir de DOCX y PDF con texto. Conservar las correcciones y descargar cada revisión. Al emitir Word o PDF desde Markdown, conservar el ejemplar cifrado y permitir su descarga junto con la fuente en un ZIP.

**Ampliaciones posteriores.** Se mantienen como propuestas diferenciadas para evitar introducir portales externos, decisiones automáticas o dependencias de IA durante la incorporación.

| Oportunidad | Criterio para incorporarla |
| --- | --- |
| Expediente de auditoría y [listas recurrentes](https://docs.opengrc.com/features/checklists/) | Conciliar solicitudes con respaldos vigentes. Pedir solo los faltantes. Descargar un paquete autorizado con versión, huella y relación de cada archivo con sus requisitos. Repetir sin clonar solicitudes ni cambiar pruebas pasadas. |
| [Revisiones de acceso](https://docs.opengrc.com/enterprise/access-reviews/) y [lecturas por campaña](https://docs.opengrc.com/enterprise/policy-acknowledgements/) | Conservar la lista revisada, validación del dueño y resolución por ronda. Ante cambios del documento pedir nueva lectura solo a los destinatarios afectados. Mantener constancias previas. |
| [Cuestionarios de terceros](https://docs.opengrc.com/features/vendor-management/#resending-questions-for-correction) | Programar reevaluaciones, alertar por vencimientos y devolver solo preguntas observadas. Reutilizar respuestas autorizadas. La entrega sigue por el canal aprobado y sin cuentas implícitas para proveedores. |
| [Incidentes](https://docs.opengrc.com/enterprise/incident-management/) y [remediación](https://docs.opengrc.com/enterprise/project-management/) | Unir cronología, evidencia, lección y acción sin duplicar compromisos. Una acción compartida conserva efectos distintos por riesgo. Mantener simulacros fuera de los totales operativos. |
| [Paneles por rol](https://docs.opengrc.com/enterprise/custom-dashboards/), [aprobaciones](https://docs.opengrc.com/enterprise/approvals-and-workflows/) y [MCP](https://github.com/LeeMangold/OpenGRC/blob/67b251ff04549f38242c940cf4eaa827b1167306/app/Mcp/Servers/OpenGrcServer.php#L75-L103) | Ofrecer vistas de Oficial, responsable y comité. Separar recordatorios de decisiones. Conservar el MCP de Tayka GRC solo para consultas con permisos vigentes. Considerar sugerencias explicables con fuente, alcance y aceptación humana en otro cambio. |

### Prioridad 0 · Objetivo de producto y ampliaciones

La siguiente visión incluye objetivos que exceden la entrega actual, como agrupar obligaciones equivalentes confirmadas, comparar dos originales, reconocer imágenes y conciliar cargas masivas.

#### 1. Matriz legal y tablas

En la [matriz legal](../../../resources/js/Pages/Compliance/Legal/LegalMatrix.vue) original, las obligaciones largas comprimían las últimas columnas hasta partir «Pendiente» y «Editar». La [regla compartida](../../../resources/js/Pages/Compliance/compliance.css) ahora protege las acciones y permite reorganizar la fila al reducirse el ancho.

- Reunir grupo o empresa, total, búsqueda, filtros y **Agregar obligación** en la cabecera. Buscar por norma, artículo, obligación completa y control. Conservar filtros por país, empresa, alcance y fecha.
- Agrupar obligaciones comunes confirmadas y desplegar diferencias por sociedad. Reservar espacio para fecha, estado, evidencia y acción. Mostrar hasta dos líneas de la obligación.

**Ejemplo de escritorio con datos sintéticos**

| Norma y artículo | Obligación y cargo | Control | Vence | Estado | Evidencia | Acción |
| --- | --- | --- | --- | --- | --- | --- |
| **Norma Alfa · art. 8** | Revisar permisos trimestralmente · Jefatura TI | CT-08 | 30/06/2028 | Pendiente | Sin respaldo | Editar |

La norma abre una ficha lateral con los once campos, incluidos el texto íntegro y el período. La ficha agrega la fuente y los pendientes, distingue lo declarado de lo verificado y permite consultar el control en modo lectura. Al volver se recuperan foco, filtros y posición.

- **Patrón común.** Pasar de filas a tarjetas etiquetadas según el ancho disponible. Reservar el desplazamiento horizontal interno para matrices comparativas con encabezados e identificador visibles.
- **Alcance.** Revisar las otras seis tablas de Cumplimiento en Cobertura, Aplicabilidad, Madurez, GAP, Benchmarks y Ediciones. Probar también Riesgos, Acciones, Incidentes, Auditorías, RACI, Excel y Biblioteca.
- **Aceptación.** Con 4.000 caracteres, cada fecha, estado corto y botón ocupa una línea sin solapamientos ni desborde de página. Probar teclado, 375–1440 px, ambos temas, barra lateral abierta y cerrada y zoom al 200 %.

#### 2. Original y Markdown en la misma revisión

| Punto de partida | Experiencia propuesta |
| --- | --- |
| Word (.docx) o PDF nuevo o histórico | **Transcribir a Markdown** conserva el original exacto. Permite leer, cotejar y descargar el archivo, el Markdown o ambos sin volver a cargarlo. |
| Markdown nativo | **Exportar Word** o **Exportar PDF** conserva la copia exacta emitida y ofrece **Descargar también Markdown** con la fuente de esa revisión. |
| Editable y PDF firmado | Tras confirmar que corresponden a la misma revisión, conservar ambos con su propia huella. Identificar de cuál procede cada transcripción. La firma permanece en el original. |

- **Fidelidad.** Conservar orden, títulos, numeración, acentos, listas, notas, enlaces, cifras y tablas. Referenciar imágenes y diagramas privados. Aplicar reconocimiento óptico local a páginas escaneadas. Señalar por página o sección cualquier omisión, ambigüedad o límite excedido.
- **Cotejo.** Comparar lado a lado, corregir y reintentar. Una omisión mantiene la etiqueta **Parcial**. Distinguir los resúmenes. El cotejo no publica, acredita cumplimiento ni confirma lecturas. **Usar como nueva versión** inicia otro borrador.
- **Custodia.** Registrar formato, huella, autor, fecha, estado y vigencia al emitir. Transcribir solo la copia autorizada. Para anonimizar, revisar también imágenes, metadatos, comentarios y texto oculto. Permitir referenciar un original externo y restringir copias y derivados en lectura, descarga, exportación y paquetes sin borrar historial.
- **Aceptación.** Recuperar original y Markdown nativo byte por byte. Comparar cifras y filas de una tabla multipágina con celdas combinadas. Localizar una página ilegible en un PDF firmado. Una exportación publicada nunca reutiliza el rótulo de borrador.

### Prioridad 1 · Cargar, conciliar y corregir

- **Biblioteca y Excel.** Simular por sociedad, hoja, encabezado y rango. Conciliar código, revisión, alcance y huella. Proponer crear, adjuntar, actualizar u omitir. Resolver contradicciones antes de aplicar la selección. Registrar cada decisión en bitácora, descargar rechazos con motivo y reintentar sin duplicar. Proteger cambios posteriores al revertir.
- **Historia documental.** Incorporar fichas de proceso, instrucciones, registros, plantillas, decisiones de arquitectura, normas externas y evidencias firmadas. Conservar estados históricos, rechazados o en revisión y vigencias desconocidas. Separar fecha de carga, vigencia y aprobación local.
- **Bandeja «Por completar».** Conservar fuente, ubicación, campo, supuesto, motivo, responsable y resolución. Empezar por activos, procesos, proveedores, dependencias y análisis de impacto. Seguir con catálogos, aplicabilidad, obligaciones, riesgos, tratamientos, objetivos y pruebas. Los supuestos quedan fuera del cumplimiento verificado.
- **Aceptación.** Repetir un lote de dos hojas conserva todos los destinos y motivos de excepción. Una revisión contradictoria y un activo sin custodio quedan pendientes sin bloquear filas válidas ni crear identidades ficticias.

### Prioridad 2 · Operar y medir

| Área | Resultado comprobable |
| --- | --- |
| Proveedores | Una ficha común con clasificación y estado de origen. Contratos e integraciones incompletos quedan en borrador por sociedad. Distinguir relación ausente de fecha desconocida. Cerrar una relación conserva las demás. |
| Evidencias | Planificar por cargo vacante u ocupado sin cuenta habilitada. Al activar, revalidar titular, permisos, filiales y período. Emitir una vez, distinguir fecha prevista y plazo efectivo y mantener revisión independiente. Separar fuente, constancia de migración y evidencia operativa. |
| Riesgos y tratamiento | Ofrecer matriz inherente y distinguir «Sin residual» de «Sin evaluación». Separar residual documentado, último evaluado y proyección por método, escala y fecha. Contar escenarios únicos, sin inferir ejes desde un puntaje. Si vence el respaldo, conservar valor y fecha con verificación pendiente. Un plan declarado terminado conserva su texto sin asignarle automáticamente 100 %. |
| Controles y panel | La declaración de aplicabilidad (SoA) detalla partes incluidas, exclusiones y justificación. Separar cobertura documental, implementación y verificación. Con 8 de 8 sociedades implementadas y 7 verificadas, el grupo sigue pendiente incluso al filtrar. La madurez exige evidencia aprobada y vigente. Los controles sin evaluar quedan fuera del promedio GAP. |
| Ejercicios | Registrar plantilla, planificación, ejecución, resultado, respaldo y revisión. Un simulacro suma cero incidentes en panel y Excel. Un evento real confirmado se vincula como incidente independiente. |

## Capabilities

### New Capabilities

- `identidad-y-servicios-corporativos` identifica al grupo, a cada proveedor y a las sociedades usuarias de cada servicio.
- `ciclos-de-riesgo` conserva el alcance, los tratamientos y el informe de cada período.
- `medidas-y-pruebas` vincula medidas compartidas con ejecuciones y revisiones independientes.
- `tablas-adaptables` define lectura y navegación según el espacio disponible.
- `representaciones-documentales` reúne originales, copias, transcripciones y cotejos por versión.

Se reservan para entregas posteriores `conciliacion-de-fuentes` y `ejercicios-sgsi`. Los requisitos de las prioridades 0 a 2 que exceden los deltas actuales quedan registrados como objetivos posteriores.

### Modified Capabilities

Las capacidades de referencia aún están en cambios abiertos. Los deltas de esta entrega son aditivos. Al preparar las especificaciones se deben conciliar con esas mismas rutas para evitar requisitos duplicados.

- `documentos-evidencias` e `intercambio-excel` amplían el historial, la planificación por cargo y la carga parcial.
- `inventarios-dependencias` y `marcos-cumplimiento` admiten antecedentes incompletos, aplicabilidad parcial y consulta legal detallada.
- `riesgos-acciones`, `direccion-indicadores` e `incidentes-auditorias` distinguen datos declarados, evaluaciones y eventos confirmados.

## Impact

- **Implementación actual.** Se reutilizan las políticas de autorización, bitácora, componentes de diseño, custodia de versiones y evaluación por método. Las migraciones añaden tablas y atributos sin sustituir los datos anteriores. La transcripción se realiza localmente y se conserva separada del original. Los ejemplares de Word y PDF emitidos desde Markdown se conservan por formato, estado, etiqueta y vigencia. El cotejo por lotes y el OCR de históricos quedan pendientes.

- **Adopción.** Probar primero un lote aislado con versiones existentes. Cotejar transcripciones parciales y conservar identificadores, huellas, permisos y vínculos. Aislar discrepancias manteniendo la consulta anterior. Ampliar cuando cada entrada tenga resultado, sin duplicados ni cambios involuntarios de indicadores.
- **Validación por entrega.** Especificar escenarios en OpenSpec, reproducir el fallo antes de implementar y verificar permisos e integridad con Pest, estados con Vitest y recorridos con Playwright en entornos aislados. Probar revocación durante la conversión y al descargar. Registrar alcance, evidencia y pendientes frente a OWASP Top 10, MITRE ATT&CK y CIS Controls. Mantener el contenido fuera de MCP.
- **Decisiones abiertas.** La generación del histórico funciona bajo demanda con límites de procesamiento documentados. Quedan por acordar los plazos de retención, el soporte de Word antiguo (.doc), la estrategia para escaneos y quién puede acreditar el cotejo de una transcripción.

Referencias del proyecto · [Alcance funcional](../../../GRC-alcance-funcional.md) · [Arquitectura](../../../Tayka-GRC-arquitectura.md) · [Sistema de diseño](../../../docs/sistema-diseno.md) · [Gestión documental](../../../docs/gestion-documental.md)
