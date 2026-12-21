# Tayka GRC · Revisión defensiva de la versión 3f8e221

**21 de diciembre de 2026 · Rama `dev` · Revisión técnica de Codex a solicitud del propietario**

[Revisión exacta en GitHub](https://github.com/MarceloPincheira/tayka-grc/commit/3f8e221abb6ff48615b2468d5a9bc15c931d2a3066bd3965c6251ed750eccb92) · [CI de la revisión](https://github.com/MarceloPincheira/tayka-grc/actions/runs/50864263961) · [Diagnósticos de tipado por archivo y línea](larastan-6-3f8e221.csv)

## Decisión recomendada

**Mantener la versión en desarrollo y exigir evidencia de la entrega antes de autorizar producción.** El código pasa el nivel de análisis estático que exige el proyecto y las pruebas de regresión. La evidencia de las imágenes y del entorno de destino todavía es insuficiente para aprobar un despliegue con información real.

1. **Actualizar la evidencia de las imágenes.** La imagen web local cambió respecto de la revisada el día anterior. Las imágenes de herramientas conservan los identificadores de una revisión que registró 23 CVE distintos de severidad alta. Hace falta determinar cuáles siguen aplicando al conjunto final.
2. **Verificar el entorno de destino.** Faltan evidencias externas de transporte, protección de objetos, identidades de servicio, custodia de claves, vigilancia y recuperación. Las pruebas con configuración de producción simulada cubren la conducta del programa.
3. **Decidir el efecto de la clasificación de documentos.** La etiqueta «Restringida» informa al lector. La autorización depende de las políticas de acceso y de la vigencia. El OSI debe confirmar si además corresponde restringir la audiencia o la descarga por nivel.

Los avisos de terceros, los diagnósticos de tipado y los controles sin evidencia de despliegue se cuentan por separado. Esta revisión no acredita ausencia de vulnerabilidades, explotación, conformidad integral ni certificación.

## Qué se comprobó

Se trabajó sobre una copia de Git de la revisión indicada, con configuración desechable, dependencias locales y PostgreSQL, Redis y objetos de prueba separados de la instalación de trabajo. La revisión manual siguió controles concretos desde el código hasta sus pruebas. El alcance automático se detalla a continuación. No se examinó el contenido del SGSI, se usaron datos sintéticos y no se probaron servicios reales de clientes o proveedores.

| Actividad | Resultado y alcance |
| --- | --- |
| Análisis PHP | Larastan 3.16.0 con PHPStan 2.4.0 y Laravel 13.48.0. **Nivel 5 sin errores.** El registro detallado confirmó 382 archivos únicos, coincidentes con los 226 de `app`, 15 de `routes`, 14 de `config`, 62 de `database` y 65 de `tests`. [Configuración](../../phpstan.neon.dist). |
| Análisis adicional | Nivel 6 con los mismos archivos. **453 diagnósticos en 162 archivos**. Esta pasada más estricta quedó fuera de la configuración de CI. |
| Interfaz | `vue-tsc --noEmit` terminó sin errores con [TypeScript estricto](../../tsconfig.json). Vitest aprobó 225 pruebas en 33 archivos. |
| Aplicación | Pest aprobó 536 pruebas, con 13.281 aserciones, sin omisiones. El recuento corresponde a una ejecución. Se repitió con una copia privada de las dependencias para permitir a Pest escribir su caché. |
| Navegador | En la [CI de este mismo commit](https://github.com/MarceloPincheira/tayka-grc/actions/runs/50864263961), Playwright aprobó 191 recorridos y omitió tres por configuración de dispositivo o datos de ejemplo. Se reutilizó el resultado de esa ejecución. |
| Respaldo | [Ensayo aislado](../../bin/verify-recovery) repetido con éxito. Tras reiniciar la cola y restaurar base y objetos en otro destino, se verificaron dos versiones y un aviso único. [Criterios](../../tests/RecoveryFixture.php). |
| Dependencias de la aplicación | `composer audit --locked` sin avisos ni paquetes abandonados en un archivo de bloqueo con 144 paquetes principales y 44 de desarrollo. `npm audit --package-lock-only` sin avisos en 224 dependencias contabilizadas por npm. Ambos resultados corresponden a los registros consultados en esta revisión. |
| Historial y procedencia | Gitleaks 8.24.3 revisó 95 commits locales, sin detecciones adicionales al aplicar las ocho [excepciones sintéticas](../../.gitleaksignore) del repositorio. La CI verificó el archivo de fuentes y rechazó la copia alterada con [la prueba de integridad](../../bin/test-source). |
| Requisitos | Validación estricta de OpenSpec para `desarrollo-completo-tayka-grc`. La [especificación de seguridad](../../openspec/changes/desarrollo-completo-tayka-grc/specs/seguridad-aplicacion/spec.md), el [alcance](../../GRC-alcance-funcional.md) y la [arquitectura](../../Tayka-GRC-arquitectura.md) se usaron como criterios. |

Distribución de las 536 pruebas PHP según el informe JUnit. Cumplimiento 199, Identidad 112, Riesgos 57, MCP 39, Inventario y gestión 37, Soporte 31, Intercambio 17, Debida diligencia 16, unitarias 16 y transversales 12. Son pruebas funcionales y de regresión. El total incluye pruebas ajenas a seguridad.

## Análisis estático de Laravel

El [nivel 6 de PHPStan](https://phpstan.org/user-guide/rule-levels) añade exigencias sobre las declaraciones de tipos. Los diagnósticos indican dónde el analizador necesita información más precisa. Su cantidad no es una medida de severidad ni un recuento de vulnerabilidades.

| Regla | Casos | Tratamiento recomendado |
| --- | ---: | --- |
| `missingType.iterableValue` | 311 | Especificar los valores esperados en listas, mapas y estructuras de datos. |
| `argument.templateType` | 73 | Aclarar los tipos de entrada y salida que las transformaciones de colecciones deben conservar. |
| `missingType.generics` | 52 | Declarar los tipos concretos de las clases genéricas utilizadas. |
| `missingType.return` | 17 | Declarar el tipo de retorno a partir de los resultados que admite cada método. |

De los 453 diagnósticos, 358 corresponden a la aplicación, 83 a pruebas y 12 a base de datos. Dentro de la aplicación se distribuyen entre Cumplimiento (135), Inventario y gestión (62), Riesgo (56), Intercambio (35), Identidad (27), Debida diligencia (23), MCP (12) y Soporte (8).

**Primer lote sugerido.** Revisar [consultas de inventario](../../app/Workspace/Queries/InventoryQuery.php) y [cobertura](../../app/Compliance/Queries/Coverage.php), con 18 diagnósticos cada una, y [presentación de plantillas](../../app/Compliance/Services/TemplatePresentation.php), con 16. Aclarar los contratos de datos, verificar los resultados con pruebas de regresión y repetir el nivel 6. Acordar la promoción del nivel en la CI una vez resueltos los diagnósticos. [Listado completo](larastan-6-3f8e221.csv).

## Inventario de imágenes y vigencia de la evidencia

Se compararon los identificadores completos devueltos por Docker con los guardados junto al informe de Trivy del **20 de diciembre de 2026** para Linux ARM64. La tabla abrevia cada identificador a 12 caracteres. El resultado histórico solo cubría severidad alta y crítica. No se ejecutó un nuevo escaneo de imágenes en esta revisión.

| Componente | ID local actual | Relación con el informe anterior | CVE altos anteriores | Críticos anteriores |
| --- | --- | --- | ---: | ---: |
| Web, Horizon y planificador | `d2ac1ad168fd` | Cambió desde `9880e94423ec`. Sin resultado aplicable | — | — |
| PostgreSQL | `18c1bcc7cac5` | Mismo identificador | 0 | 0 |
| Redis | `e6587645e81c` | Mismo identificador | 0 | 0 |
| Node de compilación | `d84bf05491ad` | Mismo identificador | 22 | 0 |
| Playwright | `6e51ecafc37c` | Mismo identificador | 23 | 0 |

El [registro histórico](imagenes.csv) tiene 46 filas de paquete y aviso, 45 combinaciones de imagen y CVE y **23 CVE distintos**. Las dos herramientas comparten 22 avisos de `tar` incluido en npm. Un aviso adicional de GStreamer aparece en dos paquetes de la imagen de navegador. Los avisos se refieren a esas herramientas. No hay base para atribuirlos al servicio web o para dar por corregidas las imágenes por el resultado del archivo `package-lock.json`.

La [validación de GitHub](../../.github/workflows/calidad.yml) comprueba dependencias y [ejecuta las pruebas](../../bin/verify). El [inventario de imágenes](../../bin/scan-images) tiene un ciclo independiente. Para cerrar esta revisión se necesita un resultado fechado por identificador, plataforma y versión de la base de avisos para cada imagen de entrega, junto con la decisión de corrección o excepción de cada aviso aplicable.

## Controles revisados bajo OWASP Top 10

Las diez categorías corresponden a [OWASP Top 10 de 2025](https://owasp.org/Top10/2025/). Cada fila identifica un control de la aplicación y la comprobación necesaria para ampliar la evidencia. Las referencias apuntan al código en la revisión indicada y a sus pruebas.

| Categoría | Evidencia estática y de regresión | Comprobación o decisión pendiente |
| --- | --- | --- |
| A01 · Control de acceso | [Concesiones](../../app/Identity/Policies/AccessPolicy.php#L78) y [riesgos](../../app/Risk/Policies/RiskPolicy.php#L28) comprueban vigencia o alcance. [Inventario](../../app/Workspace/Policies/InventoryPolicy.php#L38) valida ambos extremos al cambiar dependencias. [Excel](../../app/Exchange/Policies/ExchangePolicy.php#L12) combina permisos del módulo y del intercambio. [Pruebas de revocación](../../tests/Feature/Diligence/QuestionnaireTest.php#L418). | Recertificar concesiones antiguas por empresa, tipo y registro. Acordar audiencias documentales según clasificación. |
| A02 · Configuración | [Arranque](../../app/Providers/AppServiceProvider.php#L13) fuerza HTTPS, cookies seguras y depuración desactivada en producción. [Transporte](../../app/Http/Middleware/ProtectTransport.php#L10) aplica cabeceras y protege respuestas privadas. [Prueba con configuración simulada](../../tests/Feature/Support/OperationsTest.php#L92). | Verificar la cadena TLS, proxies de confianza, caché y acceso administrativo en el entorno definitivo. |
| A03 · Cadena de suministro | Archivos de bloqueo, [actualizaciones semanales](../../.github/dependabot.yml), verificación de dependencias y secretos. El inventario anterior de paquetes de las imágenes está separado del de la aplicación. | Identificar y evaluar cada imagen final por plataforma. Conservar informe y decisión por aviso. |
| A04 · Protección criptográfica | [Almacén de versiones](../../app/Compliance/Services/VersionVault.php#L67) cifra el contenido y [verifica los bytes](../../app/Compliance/Services/VersionVault.php#L95) al leer. [Pruebas de integridad](../../tests/Feature/Compliance/SecurityTest.php#L28) y restauración aislada. | Acreditar custodia, rotación, recuperación de claves anteriores y protección de copias y objetos en destino. |
| A05 · Inyección | El [editor](../../app/Compliance/Services/RichDocument.php#L32) valida estructura, atributos, tamaño, profundidad y cantidad de nodos. El [lector de Excel](../../app/Exchange/Services/Workbook.php#L26) rechaza fórmulas. [Pruebas de Markdown](../../tests/frontend/markdown.test.ts) y [salidas documentales](../../tests/Feature/Compliance/TemplateVersionExportTest.php). | Validar el conjunto de formatos autorizados, sus límites de consumo y la representación en las aplicaciones receptoras. |
| A06 · Diseño | La [política de evidencias](../../app/Compliance/Policies/EvidencePolicy.php#L59) separa al presentador del revisor por defecto. [Comité](../../tests/Feature/Risk/CommitteeTest.php#L50) deja pendiente el caso del candidato integrante y vuelve a verificar elegibilidad. | Decidir el voto del candidato y documentar quién autoriza excepciones a la segregación por empresa. |
| A07 · Autenticación | [Sesiones](../../app/Identity/Http/Middleware/EnsureAccess.php#L14) vuelve a verificar cuenta, versión de sesión y segundo factor. [Cambio de autenticador](../../app/Identity/Actions/ChangeAuthenticator.php#L29) y [pruebas](../../tests/Feature/Identity/ProfileMfaTest.php) cubren sustitución y reversión. | Ensayar recuperación bajo custodia y seleccionar un canal independiente para notificar cambios sensibles. |
| A08 · Integridad | [Historial de versiones](../../app/Compliance/Queries/DocumentVersionRows.php#L16) deriva autores, aprobadores y publicaciones en el servidor. [Exportación](../../app/Compliance/Http/Controllers/ExportDocumentController.php#L29) revalida identidad de la emisión y permiso. [Pruebas del historial](../../tests/Feature/Compliance/DocumentVersionRowsTest.php#L109). | Certificar el artefacto promovido y la procedencia de los respaldos remotos. Formalizar el retiro de copias descargadas. |
| A09 · Registro y alertas | La [bitácora](../../app/Support/Services/Audit.php#L9) oculta campos sensibles identificados por clave. [Alertas](../../app/Support/Actions/SecurityAlerts.php#L38) revisa dos intervalos y revalida los destinatarios. [Pruebas de entrega](../../tests/Feature/Support/SecurityAlertsTest.php#L92). | Nombrar responsable, fijar plazos, supervisar la ejecución y consolidar los registros en un destino independiente con retención definida. |
| A10 · Excepciones | [Pruebas operativas](../../tests/Feature/Support/OperationsTest.php#L12) cubren reversión al fallar el registro obligatorio y entrega posterior a la confirmación. [Reconciliación documental](../../app/Compliance/Services/VersionVault.php#L120) trata versiones dañadas. | Ensayar fallos y restauración conjunta en un entorno equivalente al de entrega con objetivos de recuperación aprobados. |

## Decisiones que afectan al uso diario

- **Biblioteca y clasificación.** La [política de descarga](../../app/Compliance/Policies/DocumentPolicy.php#L119) distingue la evidencia, la gestión, la revisión y la concesión de lectura. La [especificación de clasificación](../../openspec/changes/tabla-de-versionado-documental/specs/versionado-documental/spec.md) mantiene el nivel como metadato. Si el OSI necesita restricciones adicionales, definir una matriz de nivel, rol, empresa, lectura, descarga y exportación y validarla antes de cambiar el comportamiento. Las copias ya entregadas requieren un procedimiento aparte.
- **Supervisión de alertas.** La [configuración de referencia](../../config/security.php) agrupa cinco denegaciones o un cambio de privilegio en ventanas de 15 minutos. El [programador](../../routes/security-console.php#L7) pide la revisión cada minuto. La aplicación contempla el intervalo actual y el anterior. La [guía de operación](../operacion.md#trabajos-alertas-y-acceso) requiere supervisión y conciliación de interrupciones prolongadas. Estos valores son predeterminados. No se leyó la configuración privada de una instalación real.
- **Consultas de IA.** El [servicio de conexión](../../app/Mcp/Services/Connector.php#L37) comprueba elegibilidad y segundo factor. El [middleware de MCP](../../app/Mcp/Http/Middleware/RequireConnection.php#L18) comprueba token, cliente, conexión y alcance. [Autorización](../../tests/Feature/Mcp/AuthorizationTest.php#L90) y [consultas](../../tests/Feature/Mcp/ConsultationQueryTest.php) cubren cuentas simuladas. Antes de activar un proveedor, aceptar el tratamiento de datos y comprobar consentimiento, consulta permitida, denegación y revocación en un entorno de integración con información sintética. [Criterios del conector](../conector-mcp.md#prueba-y-retirada).

## MITRE ATT&CK y CIS Controls

Selección defensiva de [ATT&CK Enterprise](https://attack.mitre.org/matrices/enterprise/) según los flujos del [modelo de amenazas del proyecto](../../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md) y la [validación MCP](../../openspec/changes/conector-mcp-consultas/validacion.md). Se vinculan comportamientos con prevención, detección y recuperación. Es una asignación de controles, sin simulación de las técnicas ni atribución de cobertura completa a un sistema de monitoreo.

| Referencia | Control respaldado por la revisión | Evidencia operacional a solicitar | CIS v8.1 |
| --- | --- | --- | --- |
| [T1078](https://attack.mitre.org/techniques/T1078/) · Cuentas válidas | Segundo factor, baja y revocación de sesión | Acta de recertificación de cuentas y respuesta ante alertas de identidad | 5, 6, 8 |
| [T1098](https://attack.mitre.org/techniques/T1098/) · Cambios de cuenta | Permisos temporales, aprobación, bitácora y aviso al oficial | Muestreo de concesiones, suplencias y revocaciones con responsable | 5, 6, 8 |
| [T1528](https://attack.mitre.org/techniques/T1528/) y [T1550.001](https://attack.mitre.org/techniques/T1550/001/) · Tokens de aplicaciones | Consentimiento, rotación, alcance y revocación de conexiones MCP | Evidencia por proveedor del ciclo de acceso, baja y tratamiento de registros | 3, 6, 8, 15 |
| [T1213](https://attack.mitre.org/techniques/T1213/) · Repositorios de información | Visibilidad por ámbito, autorización de copias y acceso a respaldos de cuestionarios | Revisión de audiencias, descarga, conservación y distribución | 3, 6, 8 |
| [T1565](https://attack.mitre.org/techniques/T1565/) · Integridad de datos | Versiones verificadas, historial de aprobación y reversión transaccional | Cotejo periódico de objetos y evidencia de revisión independiente | 3, 8, 16 |
| [T1070.004](https://attack.mitre.org/techniques/T1070/004/) · Eliminación de archivos | Detección de una versión no disponible y aviso. Esta señal no establece intencionalidad | Registros del servicio de objetos y política de retención | 3, 8, 11 |
| [T1190](https://attack.mitre.org/techniques/T1190/) · Aplicación publicada | Restricciones de transporte, controles de entradas y autorización en servidor | Validación externa del despliegue y telemetría del perímetro | 4, 13, 16 |
| [T1195.001](https://attack.mitre.org/techniques/T1195/001/) · Dependencias y herramientas | Bloqueo de dependencias, auditoría de paquetes y comprobación de fuentes | Inventario de componentes de la entrega y procedencia firmada | 2, 7, 16 |
| [T1490](https://attack.mitre.org/techniques/T1490/) · Recuperación | Ensayo local con dos versiones y un aviso. Acredita restauración funcional | Evidencia de aislamiento de las copias y de recuperación con pérdida de datos y tiempo medidos | 11, 17 |

Para [CIS Controls v8.1](https://www.cisecurity.org/controls/v8-1), se tomaron como referencia los [controles de gestión de la organización](https://www.cisecurity.org/controls/cis-controls-list) y el programa de [seguridad del software](https://www.cisecurity.org/controls/application-software-security). El alcance operativo incluye [registros](https://www.cisecurity.org/controls/audit-log-management) y [recuperación](https://www.cisecurity.org/controls/data-recovery). El mapeo acredita evidencia parcial de controles seleccionados. La aceptación de riesgos y el cumplimiento de cada salvaguarda corresponden a la organización.

## Plan de cierre propuesto

La prioridad ordena acciones de aseguramiento. No equivale a una puntuación de vulnerabilidad. Responsables y plazos son propuestas sujetas a aprobación del OSI.

| Cuándo | Responsable propuesto | Qué debe quedar comprobado |
| --- | --- | --- |
| Antes de promover la entrega | Desarrollo y Operaciones | Por imagen y arquitectura, conservar identificación inmutable, inventario, informe vigente, decisión sobre cada aviso y firma del artefacto promovido. Revisar herramientas y servicios por separado. |
| Antes de usar datos reales | Operaciones y OSI | Verificar TLS, privacidad de caché, acceso administrativo y permisos de servicio. Acreditar cifrado, custodia y recuperación de claves. Aplicar la [guía operativa](../operacion.md#límites-del-entorno-comprobado). |
| Antes de usar datos reales | OSI y responsables de información | Aprobar audiencias y permisos por empresa y tipo de documento. Decidir si la clasificación modifica la autorización. Registrar excepciones de segregación con vigencia y revisión. |
| Antes de habilitar MCP por proveedor | OSI, privacidad e integraciones | Acordar usuarios y categorías, respaldo de consentimiento, tratamiento de datos, retención y revocación efectiva. |
| Antes de declarar continuidad y vigilancia operativas | Operaciones y equipo de respuesta | Medir pérdida máxima de datos y tiempo hasta recuperar el servicio. Demostrar entrega de alertas a destinatarios vigentes, conciliación de períodos omitidos y respuesta dentro de un plazo aprobado. |
| Próxima iteración | Desarrollo | Priorizar los 358 diagnósticos en `app`, comenzar por los tres ficheros con mayor concentración, repetir niveles 5 y 6 y mantener las pruebas de autorización e integridad. |

**Límites.** Se revisaron controles de código y pruebas de una versión concreta. No hubo un análisis ofensivo, descubrimiento de vulnerabilidades nuevas mediante revisión dirigida, prueba de penetración o acceso a la infraestructura de producción. Permanecen abiertas las [decisiones de arquitectura](../../Tayka-GRC-arquitectura.md#8-decisiones-abiertas). La [auditoría previa](seguridad.md) conserva la evidencia histórica. No se modificaron código, permisos, configuración ni datos de la instalación.
