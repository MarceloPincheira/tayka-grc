# Seguridad de la instalación local

Revisión del 20 de diciembre de 2026. Se usaron pruebas defensivas sobre el repositorio, bases de datos aisladas, imágenes de Docker locales y configuraciones de prueba. Esta revisión amplía el [modelo de amenazas, pruebas y salvaguardas del primer cambio](../../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md). No se hicieron pruebas en infraestructura de terceros ni se aceptaron riesgos en nombre del propietario.

## Matriz de control

La clasificación sigue [OWASP Top 10 de 2025](https://owasp.org/Top10/2025/). Cada fila enlaza evidencia ejecutable y conserva el límite de la revisión.

| Categoría | Verificación local y tratamiento | Pendiente |
| --- | --- | --- |
| A01 Acceso | [Inventario](../../tests/Feature/Workspace/InventoryAccessTest.php) distingue tipo, empresa y registro. [Bandeja](../../tests/Feature/Support/NoticeVisibilityTest.php) retira preguntas al vencer el área. [Descargas](../../tests/Feature/Exchange/ExchangeTest.php) comprueban derechos al servir. | Recertificar permisos antiguos sin tipo antes de concederlos de nuevo. |
| A02 Configuración | [Seguridad](../../tests/Feature/Compliance/SecurityTest.php) comprueba almacenamiento, depuración y cookies en configuración simulada. El servidor local se publica en loopback. | Verificar red, proxy, TLS, secretos e IAM del destino. |
| A03 Suministro | Composer y npm sin avisos en los proyectos bloqueados. Gitleaks sin detecciones no exceptuadas en el historial examinado. Trivy y mitigaciones abajo. | Repetir sobre el artefacto de entrega y comprobar el resultado de CI en su arquitectura. |
| A04 Protección de información | [Pruebas de documentos](../../tests/Feature/Compliance/ComplianceTest.php) cubren lectura autorizada y versiones dañadas. [Paquetes](../../tests/Feature/Diligence/QuestionnaireTest.php) comprueban integridad y ocultación. | Custodia y rotación de claves en el destino. |
| A05 Inyección | [Excel](../../tests/Feature/Exchange/ExchangeTest.php) protege las salidas y rechaza fórmulas. La carga directa de Benchmarks ya comparte el lector. [Entradas](../../tests/Feature/Compliance/SecurityTest.php) incluyen texto con marcado. | Repetir con formatos aprobados por el propietario. |
| A06 Diseño | [Decisiones](../../tests/Feature/Risk/CommitteeTest.php) revalidan elegibilidad. [Recurrencias](../../tests/Feature/Compliance/ComplianceTest.php) se pausan si se pierde autorización. | Definir voto del candidato integrante del comité. |
| A07 Identidad | [Autenticación](../../tests/Feature/Identity/AuthenticationTest.php), [recuperación](../../tests/Feature/Identity/BootstrapRecoveryTest.php) y [sesión en navegador](../../tests/browser/login.spec.ts) ejercitan segundo factor, revocación y códigos. | Ensayar custodia de recuperación con el equipo designado. |
| A08 Integridad | [Comprobación del TAR](../../bin/test-source) rechaza la alteración. [Cuestionarios](../../tests/Feature/Diligence/QuestionnaireTest.php) verifican el paquete al repetir una entrega. | Verificar la procedencia del artefacto desplegado y las copias remotas. |
| A09 Registro | [Alertas](../../tests/Feature/Support/SecurityAlertsTest.php) y [operación](../../tests/Feature/Support/OperationsTest.php) verifican trazas, umbrales y omisión de campos sensibles. | Acordar la retención y definir quién responde a las alertas y en qué plazo. |
| A10 Excepciones | [Operación](../../tests/Feature/Support/OperationsTest.php) cubre reversión ante fallos de bitácora. [Concurrencia](carga.md) comprueba idempotencia. [Recuperación](../../bin/verify-recovery) contrasta respaldos y trabajos. | Ensayo de recuperación de la entrega en su destino y tiempos aprobados. |

## MITRE ATT&CK y CIS Controls

Ampliación de los escenarios de la matriz del primer cambio. La revisión de [T1098, manipulación de cuentas](https://attack.mitre.org/techniques/T1098/) incluye el cambio de elegibilidad durante una suplencia y la caducidad de una asignación. La [prueba de privilegios](../../tests/Feature/Identity/PrivilegeTest.php) comprueba denegación y la [prueba de alertas](../../tests/Feature/Support/SecurityAlertsTest.php) comprueba señales de cambios de acceso. Para [T1565, manipulación de datos](https://attack.mitre.org/techniques/T1565/) se comprueban copias de referencias, paquetes y conservación de evidencia tras cambios de permisos. Falta correlacionar las señales con el monitoreo y las identidades externas que se elijan.

Se usa la selección de [CIS Controls v8.1](https://www.cisecurity.org/controls/v8-1) para [seguridad del software de aplicación](https://www.cisecurity.org/controls/application-software-security). Para 16.1 y 16.14 se registran requisitos, escenarios, revisión y regresiones. Para 16.2 y 16.4 se conservan los resultados de dependencias e imágenes. Para 16.8 y 16.12 se usan redes y bases de prueba separadas y Larastan antes de cada commit. La propuesta asigna revisión de código a desarrollo, parcheo a operación y aceptación residual al propietario con el oficial. Estos roles de seguimiento necesitan confirmación operativa.

## Límites de acceso en las consultas de pantalla

Para OWASP A01, MITRE ATT&CK T1078 y CIS 6 y 16 se comprueba la separación de datos cuando una cuenta válida consulta más de una empresa. Las [pruebas de controles](../../tests/Feature/Compliance/ComplianceTest.php) verifican la separación de las acciones de cada acuerdo y la ocultación de archivos sin permiso. Las [pruebas de comité](../../tests/Feature/Risk/CommitteeTest.php) comprueban que la lectura agrupada conserva la privacidad de votos abiertos y el rechazo del voto repetido.

La [prueba de arquitectura](../../tests/Unit/ControllerArchitectureTest.php) detecta llamadas estáticas directas a la fachada de base de datos y a los modelos en controladores y middleware, además de métodos de persistencia como `refresh` y `lockForUpdate`. Las pruebas funcionales siguen siendo necesarias para comprobar los permisos dentro de cada consulta, acción y descarga. Este alcance se limita al código y a pruebas con datos sintéticos en entornos aislados.

## Perfil e interacción con avisos

La [validación del conector MCP](../../openspec/changes/conector-mcp-consultas/validacion.md) recoge por separado los controles y riesgos de las autorizaciones de lectura gestionadas desde Mi perfil.

| Referencias de la matriz | Evidencia local |
| --- | --- |
| OWASP A01 y A07, MITRE ATT&CK T1078, CIS 5 y 6 | [Cuenta](../../tests/Feature/Identity/ProfileTest.php) comprueba identidad de sesión, límites de intentos, revocación de las demás sesiones y continuidad del segundo factor. [Perfil y avisos](../../tests/browser/personal.spec.ts) vuelve a iniciar sesión en móvil y escritorio con una cuenta aislada. |
| OWASP A01, A07 y A09, MITRE ATT&CK T1078 y T1098, CIS 6 y 8 | [Cambio de autenticador](../../tests/Feature/Identity/ProfileMfaTest.php) comprueba reautenticación, caducidad, límite independiente de cinco intentos por minuto en cada paso, aislamiento por sesión y cuenta, rotación con revocación, aviso y reversión si falla la bitácora. [Recorrido](../../tests/browser/ciclo-2fa.spec.ts) con una cuenta aislada, sin capturas, vídeo ni trazas. Incluye cancelación sin red, almacenamiento del navegador y acceso posterior. |
| OWASP A01 y A08, MITRE ATT&CK T1565, CIS 3 y 16 | [Foto](../../tests/Feature/Identity/ProfilePhotoTest.php) verifica límites, recodificación, caché privada y aislamiento entre usuarios. La bitácora registra la operación sin la imagen. |
| OWASP A01 y A09, MITRE ATT&CK T1078, CIS 6 y 8 | [Avisos](../../tests/Feature/Support/NoticeVisibilityTest.php) verifica el filtro previo al límite de tres, las bajas de permisos y la lectura idempotente. El servidor resuelve los destinos internos. |

Las pruebas cubren el entorno local. Quedan pendientes la política de retención de imágenes en respaldos y la verificación de los límites de peticiones en el despliegue final.

El reemplazo sigue la [guía de OWASP para cambios de factor](https://cheatsheetseries.owasp.org/cheatsheets/Multifactor_Authentication_Cheat_Sheet.html#changing-mfa-factors). El aviso se entrega en la bandeja personal. Queda pendiente definir un canal independiente para notificar cambios de seguridad y verificar la política de caché en el proxy de producción.

## Evaluaciones y panel ejecutivo

| Referencias | Evidencia y alcance local |
| --- | --- |
| OWASP A01 y A06, MITRE ATT&CK T1078, CIS 6 y 16 | [Origen y permisos](../../tests/Feature/Risk/RiskOriginTest.php) cubre el inventario de la empresa, los alcances, la fecha de corte y el aislamiento de resultados del panel. |
| OWASP A08 y A09, MITRE ATT&CK T1565, CIS 8 y 16 | [Evaluaciones](../../tests/Feature/Risk/GuidedAssessmentTest.php) valida factores y referencias, recalcula los puntajes y comprueba los respaldos. Se excluye el puntaje de los nuevos eventos de simulación. Los eventos anteriores conservan su contenido. |
| OWASP A01 y A08, MITRE ATT&CK T1565, CIS 16 | [Resumen](../../tests/browser/ux-dashboard.spec.ts) y [métodos](../../tests/browser/ux-risk-methods.spec.ts) ejercitan contadores, filtro de empresa, persistencia y separación de borradores sobre datos ficticios. |

La revisión cubre los flujos locales y sus denegaciones. Quedan pendientes la prueba de carga con el volumen de cada instalación y la validación del apetito de riesgo por el órgano responsable.

## Revisión de la interfaz de escritorio

| Referencias de la matriz | Alcance y evidencia local |
| --- | --- |
| OWASP A01, MITRE ATT&CK T1078, CIS 6 | [Búsqueda](../../tests/Feature/Workspace/WorkspaceTest.php) distingue registros homónimos de dos sociedades. Un lector solo recibe la sociedad de su resultado autorizado. La consulta de nombres se limita a empresas presentes tras aplicar permisos, orden y límite. El [recorrido restringido](../../tests/browser/audit-navigation.spec.ts) comprueba la denegación directa de la bitácora. |
| OWASP A01 y A09, MITRE ATT&CK T1078, CIS 3 y 8 | [Comunicaciones](../../tests/Feature/Workspace/WorkspaceTest.php) comprueba el aislamiento de notas y la consulta del historial. La [prueba de interfaz](../../tests/browser/ux-review.spec.ts) abre un borrador privado, comprueba que el editor compartido esté vacío y recupera el borrador al volver. No se almacena el borrador en el navegador de forma persistente. |
| OWASP A08, MITRE ATT&CK T1565, CIS 16 | [Entregas](../../tests/browser/audit-delivery.spec.ts) recorre la selección y exclusión de datos, descarga y confirmación separadas. El [entorno de revisión](../../bin/review-ux) usa credenciales, base y archivos privados de prueba aislados. Las imágenes se generan con datos ficticios y quedan fuera del repositorio. |

Estas pruebas son locales. Quedan pendientes la validación de los permisos asignados por la organización en el despliegue y la comprobación del monitoreo externo.

## Retirada de la función 11

Tras la auditoría se retiró la gestión de guardias. Estas pruebas de regresión complementan la revisión original.

| Referencias de la matriz | Evidencia y límite |
| --- | --- |
| OWASP A01, ATT&CK T1078, CIS 6 | [Organización](../../tests/Feature/Identity/OrganizationTest.php) verifica que las antiguas rutas devuelvan 404 incluso al oficial. [Continuidad](../../tests/Feature/Identity/ContinuityTest.php) comprueba que una baja no exponga los turnos ni genere tareas para sustituir a sus contactos. |
| OWASP A08, ATT&CK T1565, CIS 16 | [Incidentes](../../tests/Feature/Risk/RiskTest.php) comprueba que el seguimiento conserve los datos históricos sin devolverlos al navegador. Los incidentes nuevos y los [ejemplos locales](../../tests/Feature/ReviewSeederTest.php) se registran sin turno ni contactos. |

La retirada conserva los datos existentes. Queda pendiente definir su plazo de retención y el de las copias de respaldo.

## Catálogos y ejemplos locales

| Referencias de la matriz | Evidencia y límite |
| --- | --- |
| OWASP A01 y A07, ATT&CK T1098, CIS 6 | [Organización](../../tests/Feature/Identity/OrganizationCatalogTest.php) comprueba altas y cambios solo por el oficial. [Carga local](../../tests/Feature/ReviewSeederTest.php) comprueba que se mantienen la cuenta y los roles existentes. Los permisos temporales del OSI de práctica se limitan al identificador y la sociedad de cada cuestionario sintético. |
| OWASP A04 y A08, ATT&CK T1565, CIS 16 | [Descargas](../../tests/Feature/ReviewDownloadsTest.php) prueba denegación, archivos cifrados en el disco privado y sustitución de referencias en el ZIP. [Excel](../../tests/Feature/Exchange/ExchangeTest.php) rechaza la vista previa si cambia la identidad del cargo. |
| OWASP A09 y A10, CIS 8 y 16 | La bitácora registra la revisión anterior y la nueva del catálogo. La carga se serializa en PostgreSQL y deja un evento de sistema al confirmar. Las pruebas fuerzan un fallo de escritura al final del proceso y verifican la reversión y conservación de archivos previos. |

La carga se limita al desarrollo local y las pruebas. Un cierre abrupto del proceso podría dejar objetos privados huérfanos antes de confirmar la transacción. En ese caso hay que reconciliar el almacenamiento con las versiones y paquetes registrados antes de retirar archivos. Los controles de infraestructura y retención del despliegue siguen pendientes.

## Imágenes y dependencias

Se ejecutó `sh bin/scan-images` antes y después de actualizar. Trivy usó la base del 20 de diciembre, 07:12 UTC, filtrada a severidades alta y crítica. La tabla cuenta CVE distintos en cada imagen linux/arm64. El [CSV](imagenes.csv) conserva cada combinación de paquete y alerta después de la revisión. Un CVE puede aparecer en varios paquetes o imágenes.

| Imagen e identificador local abreviado | Altas antes | Altas después | Críticas después |
| --- | ---: | ---: | ---: |
| PHP web, Horizon y planificador · 9880e94423ec | 2 | 0 | 0 |
| PostgreSQL · 18c1bcc7cac5 | 1 | 0 | 0 |
| Redis de cola y caché · e6587645e81c | 0 | 0 | 0 |
| Node de compilación · d84bf05491ad | 37 | 22 | 0 |
| Playwright · 6e51ecafc37c | 23 | 23 | 0 |

Se reconstruyeron web y PostgreSQL sin caché, con BusyBox 1.38.0-r13 y SQLite 3.54.1-r1 en web. Se comprobó el arranque, la cuenta de oficial, migraciones y Horizon. Node 24 se construye en Alpine 3.25 con actualización de paquetes. Se repitieron la instalación bloqueada y las pruebas. Al actualizar un entorno con la imagen anterior hay que reinstalar los binarios de las herramientas en el nuevo contenedor.

### Actualización del 21 de diciembre de 2026

El [control de imágenes](../../bin/scan-images) usó la base de Trivy del 21 de diciembre a las 13:07 UTC, antes y después de la corrección. Se compararon imágenes locales de Linux arm64. Cada columna de alertas cuenta identificadores distintos por imagen. Las dos imágenes de herramientas compartían 22 de los 23 avisos altos.

| Imagen | ID inicial | Altas iniciales | ID verificado | Altas finales | Críticas finales |
| --- | --- | ---: | --- | ---: | ---: |
| Web, Horizon y planificador | `d2ac1ad168fd` | 0 | `d2ac1ad168fd` | 0 | 0 |
| PostgreSQL | `18c1bcc7cac5` | 0 | `18c1bcc7cac5` | 0 | 0 |
| Redis de caché y cola | `e6587645e81c` | 0 | `e6587645e81c` | 0 | 0 |
| Node | `d84bf05491ad` | 22 | `c4df1e097aa5` | 0 | 0 |
| Chromium para Playwright | `6e51ecafc37c` | 23 | `f1742ea4ff65` | 0 | 0 |

- **Compilación.** Se comprobó que npm 11.21.3 y 12.2.3 empaquetaban tar 7.5.22. La [imagen de herramientas](../../docker/node.Dockerfile) copia Node 24.24.0 y Bun 1.5.0 desde sus imágenes de origen. Bun instala con `package-lock.json` congelado y sin scripts de instalación. Dos instalaciones conservaron el bloqueo. La ausencia del archivo y una versión incompatible se rechazaron. Se comprobaron los nombres y versiones instalados contra el bloqueo. Los scripts siguen ejecutándose en Node.
- **Navegador.** Se mantuvo [Playwright](https://playwright.dev/docs/docker) 1.66.1 en la [imagen de pruebas](../../docker/browser.Dockerfile). Se desinstalaron npm y los dos paquetes afectados de GStreamer que Chromium no requiere en estos recorridos. Validar las dependencias por separado si se incorpora otro navegador.
- **Control de entrega.** Con la imagen anterior de Playwright el comando mostró los avisos y devolvió un error. Una simulación sin informe también falló. Con las cinco imágenes actualizadas se obtuvieron los cinco informes y el comando terminó correctamente. Se mantuvieron los avisos sin corrección disponible dentro del alcance. La CI comprueba los paquetes del proyecto con Composer y npm por separado.
- **Límites.** El resultado cubre paquetes reconocidos en el sistema de archivos final y severidades alta y crítica. Trivy identificó Alpine 3.25.1 y analizó sus paquetes, pero advirtió que la versión faltaba en su lista de fin de soporte. Los binarios copiados sin metadatos de paquetes requieren seguimiento de versiones independiente. Siguen pendientes la ejecución en GitHub Actions y la revisión del artefacto de despliegue.

Esta medida contribuye a [OWASP A03](https://top10.owasp.org/2025/A03_2025-Software_Supply_Chain_Failures/), [CIS 7](https://www.cisecurity.org/controls/continuous-vulnerability-management) y [CIS 16](https://www.cisecurity.org/controls/application-software-security). Frente a [MITRE ATT&CK T1195.001](https://attack.mitre.org/techniques/T1195/001/), la comprobación cubre dependencias y herramientas con avisos conocidos. La integridad de la cadena de distribución requiere controles adicionales de procedencia y firma.

### Análisis estático de PHP

Se reprodujeron 453 diagnósticos del nivel 6 en 162 archivos sobre la revisión `3f8e221`. Se declararon tipos de las relaciones, colecciones, entradas y respuestas, se compartieron estructuras de datos y se separaron transformaciones de las consultas. La [configuración común](../../phpstan.neon.dist) analiza aplicación, rutas, configuración, base de datos y pruebas. El análisis final de 383 archivos terminó con cero errores, sin línea base, exclusiones nuevas ni supresiones adicionales. Las pruebas de comportamiento siguen siendo necesarias para verificar las reglas de negocio y los permisos.

### Regresión del 21 de diciembre

Se verificaron el árbol de trabajo y el hook de pre-commit sobre un índice temporal. Pasaron Pint, TypeScript, la compilación, 536 pruebas de Pest, 225 de Vitest y la recuperación aislada. En el primer recorrido de Playwright, dos pruebas de escritorio agotaron la espera mientras también se ejecutaban comprobaciones de servidor. Pasaron por separado y en una nueva ejecución completa con tres trabajadores, sin modificar los límites. El resultado final fue de 191 pruebas correctas y tres omisiones previstas por plataforma o por requerir datos de ejemplo.

La revisión adicional con ejemplos requiere una base nueva para vincular los datos al primer oficial. Con el entorno aislado se repitieron los ocho recorridos de cobertura, panel, madurez y riesgos después de que un ciclo agotara la espera. Los ocho pasaron.

## Reproducción y límites

Usar los [comandos de calidad](../../README.md#comprobaciones-locales). Para reconstruir y medir sin usar una instalación de producción

```sh
docker compose --profile tools build --pull --no-cache web postgres queue node browser
docker compose run --rm -T node sh bin/install-frontend
just analyse
sh bin/scan-images
sh bin/verify-load
```

Las imágenes se identifican por su huella local. Las etiquetas de base y los catálogos pueden cambiar. Gitleaks detectó la ruta sintética `compliance/v2` en el campo `object_key` de [la prueba de entregas](https://github.com/MarceloPincheira/tayka-grc/blob/d7041c137b17ffb2a9d8faa6b400f27adabdbe034ad3eaa4701655e2b77abbff/tests/Feature/Diligence/QuestionnaireTest.php#L386). Se verificó que es el nombre ficticio de un objeto de prueba y se agregó su huella exacta de archivo, línea y commit a las [excepciones del proyecto](../../.gitleaksignore). No se excluyeron directorios, reglas ni nombres de campo. Se comprobó el historial local. No se publicaron resultados fuera del equipo. Un resultado local favorable no garantiza ausencia de vulnerabilidades ni acredita una certificación.

## Alcance del grupo y continuidad de cargos

La [declaración corporativa](../alcance-grupo.md) y la [asignación de cargos](../continuidad-cargos.md) incluyen la relación entre riesgos y pruebas. En la revisión local pasaron 218 pruebas Pest, 38 de Vitest y 76 recorridos de Playwright. Se repitieron los ocho recorridos de alcance y aplicabilidad tras ajustar los textos. Pasaron Larastan, comprobación de tipos, recuperación aislada y la prueba local de carga.

El resultado cubre la aplicación y los datos de prueba. La elección de sociedades y titulares, la revisión de permisos personales y el contraste de las fechas y del certificado con el documento emitido corresponden al gestor del grupo.

## Flujos de escritorio y cierre

Se ampliaron los recorridos con cuentas sintéticas en proyectos de prueba. Las referencias se corresponden con la matriz anterior. Las pruebas automáticas verifican los casos indicados dentro de la aplicación. Quedan fuera la identidad federada, la entrega a un tercero real y el monitoreo de infraestructura.

| Referencia | Evidencia y límite observado |
| --- | --- |
| OWASP A01 y A07, ATT&CK T1078 y T1098, CIS 5 y 6 | [Administración](../../tests/browser/ciclo-administracion.spec.ts) comprueba concesión, verificación, revisión y revocación por baja. [Cumplimiento](../../tests/browser/ciclo-cumplimiento.spec.ts) separa a quien presenta de quien aprueba y vuelve a comprobarlo después de corregir la versión. |
| OWASP A01 y A08, ATT&CK T1565, CIS 3 y 16 | [Paquetes](../../tests/Feature/Diligence/QuestionnaireTest.php) limita remitentes y revalida la entrega. [Trabajo diario](../../tests/browser/ciclo-trabajo.spec.ts) comprueba que desactivar un canal no publique el borrador en otro. La URL de un recordatorio selecciona únicamente una entrada compartida ya autorizada. |
| OWASP A08 y A09, ATT&CK T1565, CIS 8 y 16 | [Bitácora](../../tests/Feature/Workspace/WorkspaceTest.php) separa historiales con el mismo número y rechaza consultas sin autorización. [Riesgos](../../tests/browser/ciclo-riesgo.spec.ts) comprueba el cierre con respaldo vigente, el voto separado, el bloqueo del acta y su enmienda. [Excel](../../tests/browser/exchange.spec.ts) exige motivo de reversión y muestra el resultado al volver al historial. |

## Biblioteca documental

Revisión local de las funciones 22 y 24. Las referencias siguen la clasificación de la matriz de este proyecto. Los resultados corresponden a los escenarios probados con datos sintéticos.

| Referencias | Evidencia comprobable |
| --- | --- |
| OWASP A01 y A04, MITRE ATT&CK T1078, CIS 6 y 16 | [Vigencia sin fecha final](../../tests/Feature/Compliance/DocumentLibraryTest.php) comprueba inicio futuro, permisos, lecturas, sustitución y retiro. La [creación y publicación](../../tests/browser/ciclo-vigencia-documental.spec.ts) verifica la fecha vacía y la audiencia de confirmación. |
| OWASP A01 y A08, MITRE ATT&CK T1565, CIS 3 y 16 | La [lectura directa](../../tests/browser/ciclo-lectura-directa.spec.ts) comprueba que la consulta de la ficha conserva el original y que se requiere una acción explícita para transcribirlo. La [prueba de historial](../../tests/browser/ciclo-historial-documentos.spec.ts) distingue la versión en pantalla al navegar entre ediciones. |
| OWASP A08, MITRE ATT&CK T1565, CIS 16 | [Maximizar y restaurar](../../tests/browser/ciclo-vista-acotada.spec.ts) conserva la consulta sin volver a solicitar el contenido ni escribir en las rutas de evidencias. El [lector](../../tests/browser/ciclo-ancho-lectura.spec.ts) reutiliza el PDF y la [transcripción](../../tests/browser/ciclo-lectura-directa.spec.ts) mantiene la confirmación antes de descartar correcciones. El alcance es la interfaz de lectura. Queda pendiente comprobar el visor PDF nativo de cada navegador de destino. |
| OWASP A01 y A07, MITRE ATT&CK T1078, CIS 5 y 6 | [Biblioteca](../../tests/Feature/Compliance/DocumentLibraryTest.php) comprueba afiliación, término del vínculo, exclusión del auditor externo de la difusión general, permisos individuales, vigencia, controles vinculados y revocación durante una exportación. |
| OWASP A04, A08 y A09, MITRE ATT&CK T1565, CIS 3 y 8 | [Versiones privadas](../../tests/Feature/Compliance/MarkdownDocumentTest.php) verifica el almacenamiento cifrado, la detección de daño y el rechazo de ediciones concurrentes tanto de texto como de adjuntos. Las pruebas de biblioteca verifican que el evento de exportación identifique el formato sin incluir el contenido ni la nota de origen. |
| OWASP A05 y A08, MITRE ATT&CK T1190, CIS 16 | [Edición](../../tests/frontend/markdown.test.ts), [navegador](../../tests/browser/ciclo-markdown.spec.ts) y [copias](../../tests/Unit/DocumentExportTest.php) cubren marcado no confiable, recursos remotos, conservación de código inerte, tablas anchas y límites de composición. |
| OWASP A06 y A08, MITRE ATT&CK T1565, CIS 16 | [Transiciones](../../tests/Feature/Compliance/DocumentLibraryTest.php) comprueba intentos de tramitar una versión de trabajo sustituida desde otra sesión, el mantenimiento de la publicación vigente y la conservación del vínculo histórico de una evaluación. |
| OWASP A01, A04 y A09, MITRE ATT&CK T1078, CIS 3, 6 y 8 | [Logo del grupo](../../tests/Feature/Identity/GroupLogoTest.php) cubre el permiso exclusivo del OSI habilitado, las revisiones concurrentes, el rechazo de archivos inválidos, la recodificación sin metadatos, el cifrado de la imagen y la bitácora sin contenido del archivo. |
| OWASP A01 y A08, MITRE ATT&CK T1565, CIS 3 y 16 | [Emisiones](../../tests/Feature/Compliance/DocumentIssueTest.php) y [transcripciones](../../tests/Feature/Compliance/TranscriptionTest.php) comparan las copias con la fuente, comprueban la revocación de acceso y distinguen los cambios de presentación. El [recorrido del navegador](../../tests/browser/ciclo-markdown.spec.ts) comprueba la configuración, las descargas y la retirada del logo con datos sintéticos. |
| OWASP A01, A04 y A08, MITRE ATT&CK T1078 y T1565, CIS 3, 6, 8 y 16 | [Plantillas y versiones](../../tests/Feature/Compliance/DocumentTemplateTest.php) comprueba el permiso del OSI, las revisiones concurrentes, la restricción por tipo, el cifrado, la alteración de contenido y los límites de lectura. Cada registro de creación o edición en bitácora identifica la revisión sin guardar el texto ni las imágenes. |
| OWASP A01 y A08, MITRE ATT&CK T1565, CIS 3, 6 y 16 | [Control de versiones](../../tests/Feature/Compliance/DocumentVersionRowsTest.php) cubre el rechazo de filas o aprobadores enviados por el cliente, la exclusión de borradores anteriores, la revocación y la separación entre observación y aprobación. Las pruebas de [Word y PDF](../../tests/Feature/Compliance/TemplateVersionExportTest.php) y [Markdown](../../tests/Feature/Compliance/TemplateExportTest.php) comprueban datos literales y conservación de la fuente. La clasificación informa al lector. Cualquier requisito de control de acceso por nivel requiere una política adicional. |
| OWASP A01 y A08, MITRE ATT&CK T1565, CIS 3 y 16 | La [prueba de actualización](../../tests/Feature/Compliance/DocumentTemplateTest.php) comprueba que una plantilla retirada no admita altas directas por identificador. Verifica la continuidad de las versiones, la exportación y la conservación de modelos personalizados. La [galería](../../tests/browser/ciclo-plantillas.spec.ts) comprueba los cinco modelos iniciales. |
| OWASP A05, A08 y A10, MITRE ATT&CK T1190, CIS 3 y 16 | [Editor](../../tests/frontend/rich-editor.test.ts), [exportaciones](../../tests/Feature/Compliance/TemplateExportTest.php) y [navegador](../../tests/browser/ciclo-plantillas.spec.ts) cubren el esquema de contenido permitido, la composición con imágenes locales, el rechazo de recursos externos y la separación entre vista previa y emisión. |
| OWASP A01 y A08, MITRE ATT&CK T1565, CIS 3 y 16 | [Plantillas y versiones](../../tests/Feature/Compliance/DocumentTemplateTest.php) comprueba el cifrado de los ajustes por versión, el rechazo de campos y estilos ajenos al esquema y la protección de avisos y logo. [Edición en la hoja](../../tests/browser/ciclo-franjas.spec.ts) verifica el aislamiento de cada copia, la cancelación sin envío y el bloqueo del cierre mientras se guarda. |
| OWASP A01 y A04, MITRE ATT&CK T1078, CIS 6 y 16 | El gestor de procedimientos recibe el logo de presentación solo si algún modelo autorizado lo incluye. Las [pruebas de permisos](../../tests/Feature/Compliance/DocumentTemplateTest.php) cubren el acceso al catálogo, las ubicaciones admitidas y la imposibilidad de ocultar, sustituir o habilitar el logo desde la copia. El [recorrido de Biblioteca](../../tests/browser/ciclo-markdown.spec.ts) valida la restauración del diseño sin modificar el archivo del grupo. |

Se ejecutaron `composer audit --locked` y `npm audit --audit-level=high` en contenedores. Ninguno notificó vulnerabilidades en las dependencias examinadas. Hay que repetir la revisión al cambiar las versiones instaladas.

Para las plantillas queda pendiente medir el consumo de memoria al abrir catálogos extensos con múltiples imágenes, además de revisar el contraste de cada diseño personalizado y la fidelidad en las aplicaciones de oficina del destinatario.

Quedan pendientes la validación de la custodia de claves y objetos en el entorno de destino, las pruebas con la infraestructura de distribución real y la revisión de las audiencias por el responsable del SGSI. Las copias ya descargadas están fuera del control de revocación de la aplicación. El equipo debe gestionar su circulación y retiro.

## Control de acceso por perfil

Las pruebas usan datos sintéticos y la base PostgreSQL aislada. La revisión sigue el [alcance de autorización](../../openspec/changes/perfiles-de-permisos-rbac/design.md).

| Referencia | Prueba reproducible | Límite operativo |
| --- | --- | --- |
| OWASP Top 10 A01 | [Matriz de permisos](../../tests/Feature/Rbac/PermissionsTest.php), [superficies de entrada](../../tests/Unit/AccessBoundariesTest.php), [archivos](../../tests/Feature/Compliance/ExportPermissionsTest.php) y [auditor](../../tests/Feature/Risk/AuditReaderTest.php). Se comprueban empresa, registro, vigencia, decisiones y denegación antes de entregar originales. | El inventario de entradas localiza rutas nuevas. Cada operación necesita además pruebas de comportamiento. |
| MITRE ATT&CK T1098 | [Perfiles y reemplazos](../../tests/Feature/Identity/PermissionProfilesTest.php) ejercita autoasignación, alteración del trámite, rol de soporte, revocación, relevo, bajas concurrentes y fallo de bitácora. | Revisar cuentas privilegiadas y avisos en el entorno de destino. La cuenta técnica de instalación se controla en el host. |
| CIS Controls 6 | [Catálogo](../../resources/rbac.csv), [verificación](../../tests/Feature/Identity/CheckRbacTest.php) y [navegación](../../tests/browser/perfiles.spec.ts). Incluye recertificación y comprobación de acceso residual. | Antes de habilitar el servicio en cada instalación, ejecutar el verificador descrito en [operación](../operacion.md) y conciliar incidencias con el OSI. |

El acceso delegado a la bitácora incluye metadatos del evento. La vista de cambios completos está reservada al OSI. Las cuentas P06 solo consultan el expediente liberado dentro del período permitido. Una revisión externa y el control independiente de las cuentas de infraestructura quedan a cargo de la instalación.

## Grupo opcional y aislamiento entre empresas

Pruebas locales sobre empresas sintéticas. La identidad corporativa organiza las consultas y deja intactos los permisos de cada registro.

| Referencia | Evidencia | Pendiente en cada instalación |
| --- | --- | --- |
| OWASP Top 10 A01 y A06, MITRE ATT&CK T1078, CIS Controls 6 | [Contexto y servicios](../../tests/Feature/Workspace/CorporateServicesTest.php) limita las empresas de un usuario con permiso parcial. [Auditoría](../../tests/Feature/Risk/AuditReaderTest.php) comprueba la omisión del grupo y de la custodia en una sesión restringida. | Conciliar las concesiones vigentes y las empresas gestionables de cada usuario. |
| OWASP A04, CIS Controls 3 y 16 | [Plantillas](../../tests/Feature/Compliance/TemplateExportTest.php) comprueba la presentación documental sin inventar empresas. [Recorrido por módulos](../../tests/browser/alcance-modulos.spec.ts) comprueba los destinos del menú y la selección de empresas con grupo y sin él. | Revisar las versiones históricas y los textos libres de las plantillas propias antes de difundirlos. |

## Eventos del sistema e integridad

La [guía de verificación](integridad-eventos.md) describe qué se registra, cómo investigar, qué se excluye y cómo preservar comprobantes. La revisión local se limita a los escenarios ejercitados.

| Referencia | Evidencia | Pendiente de operación |
| --- | --- | --- |
| [OWASP A09 de 2025](https://owasp.org/Top10/2025/A09_2025-Security_Logging_and_Alerting_Failures/) y [registro seguro](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html) | [Solicitudes](../../tests/Feature/SystemEvents/RequestEventsTest.php) comprueba accesos, errores e identidad descartada. [Consulta](../../tests/Feature/SystemEvents/ConsultationTest.php) comprueba restricciones y ocultación de detalles. | Integrar la revisión de señales y los fallos de persistencia en el monitoreo externo. |
| [MITRE ATT&CK T1565.001](https://attack.mitre.org/techniques/T1565/001/) | [Integridad](../../tests/Feature/SystemEvents/IntegrityTest.php) simula un cambio directo, alteración del historial y pérdida de sus últimas entradas. | Separar propietarios, custodiar el comprobante más reciente y supervisar cambios de esquema desde fuera de la base. |
| [CIS Control 8](https://www.cisecurity.org/controls/audit-log-management) | [Recorrido](../../tests/browser/ciclo-eventos.spec.ts) con cuentas separadas y [restauración](../../bin/verify-recovery) con comprobante independiente del respaldo. | Definir frecuencia de revisión, custodia, retención y ensayos con volumen real. |

## Identidad corporativa y custodia

La validación local cubre el directorio, obligaciones, declaraciones y acceso a versiones de evidencia. Se utilizan escenarios sintéticos en contenedores aislados.

| Referencias | Control y evidencia | Pendiente |
| --- | --- | --- |
| OWASP A01 y A06 · MITRE ATT&CK T1078 · CIS 6 y 16 | [Identidad](../../tests/Feature/Identity/CorporateGroupTest.php), [declaraciones](../../tests/Feature/Compliance/GroupDeclarationTest.php) y [matriz legal](../../tests/Feature/Compliance/LegalCompaniesTest.php) cubren permiso, revisión, ausencia de grupo y selección limitada a sociedades autorizadas. | Revisar las concesiones efectivas por empresa en cada instalación. |
| OWASP A01 y A04 · MITRE ATT&CK T1213 · CIS 3 y 6 | [Consultas privadas](../../tests/Feature/Workspace/SavedEvidenceSearchTest.php) y [evidencias](../../tests/Feature/Workspace/EvidenceSearchTest.php) verifican el propietario, la revocación del acceso y las comparaciones. | Contrastar la política de conservación y custodia documental con la del operador. |
| OWASP A08 y A09 · MITRE ATT&CK T1565.001 · CIS 8 y 11 | [Rectificación](../../tests/Feature/Identity/RectifyGroupCustodyTest.php) cubre simulación, referencias con cascada, permisos, retirada interrumpida y comprobación de eventos. El archivo queda fuera del directorio. | Restringir el acceso administrativo a consola y respaldos. Las fichas con actividad requieren evaluación individual. |

## Integración continua y detección de secretos

El control de la cadena de suministro y de la configuración de CI cubre parte de OWASP Top 10, MITRE ATT&CK T1552.001 y CIS Control 16. GitHub Actions obtiene el historial completo con permisos de lectura y ejecuta Gitleaks sin red y con los valores ocultos. Las dos excepciones nuevas identifican cada revisión, ruta, regla y línea. Corresponden a una contraseña sintética de una prueba negativa y a la suma pública de un recurso. Se comprobó que el historial pasa y que volver a analizar la línea de prueba fuera de su revisión produce un hallazgo y código de salida 1.

`sh bin/verify` crea entornos de prueba distintos para los cambios de configuración global, los ejemplos de interfaz, la carga y la recuperación. Los escenarios del SGSI y de UX se ejecutan en serie dentro de su propio entorno. No se publican las credenciales de los usuarios de prueba ni las capturas como artefactos. Se conservan las auditorías de dependencias y de las cinco imágenes. El escaneo solo cubre patrones detectables en las referencias descargadas. Cada alerta nueva requiere revisión individual y, si corresponde a una credencial real, su revocación.

La verificación previa detectó once avisos en seis paquetes de Composer. Se actualizaron únicamente esos paquetes dentro de las restricciones existentes. Se repitieron `composer validate --strict`, la instalación desde el archivo de bloqueo, `composer audit --locked` y la auditoría de npm sin avisos de vulnerabilidad. Esta comprobación depende de las bases de avisos disponibles en cada ejecución.

El entorno separado de búsqueda usa el modelo de la revisión fijada, las redes internas de pruebas e inferencia y una entrada de OCR sintética. El análisis de imágenes actual cubre las cinco imágenes base del pipeline. La imagen adicional de inferencia queda fuera de ese análisis.
