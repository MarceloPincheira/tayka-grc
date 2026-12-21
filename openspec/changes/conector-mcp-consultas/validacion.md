# Función 29 · Alcance y validación

Se probó el servidor de Tayka GRC en contenedores con datos ficticios, bases de pruebas aisladas y claves de uso exclusivo de los ensayos. La [guía de instalación](../../../docs/conector-mcp.md) recoge la configuración, la política de divulgación y los pasos para validar el acceso remoto.

## Secuencia de desarrollo

1. Se definieron la propuesta, el diseño y los escenarios de [consultas MCP](specs/consultas-mcp/spec.md) y se validaron en modo estricto.
2. Se comprobaron fallos antes de implementar los puntos de entrada y consultas. Las pruebas de OAuth y MCP recibieron rutas ausentes, las de dominio no encontraron el objeto de consulta, Vitest no pudo resolver el módulo de presentación y Playwright no encontró la pestaña Conexiones.
3. Se repitieron los casos después de implementar. Una prueba de rendimiento detectó consultas repetidas al consultar 50 riesgos. El cálculo del estado de respaldo quedó agrupado y se exige menos de 15 consultas SQL en ese escenario.
4. Un caso de integración reprodujo el error al retirar el rol de oficial. La cuenta conserva los roles del guard web al autenticarse con Passport y cada llamada vuelve a resolverlos. Se verificó el cambio sin renovar el token. Tres comprobaciones fallaron al especificar la identificación del emisor y pasaron después de incluirlo en los metadatos y en ambos retornos.
5. Se añadieron comprobaciones de regresión para el retorno con espacios, revocación de códigos de usuarios distintos, tipos de datos de argumentos y una sesión web de otro titular. Estos casos ya pasaban al añadirlos.

## Evidencia local

La suite completa terminó con 407 pruebas Pest aprobadas (39 específicas del conector), 158 de Vitest y 163 de Playwright. Se omitió en móvil una prueba de apariencia exclusiva de escritorio. Los cuatro recorridos de MCP en navegador pasaron. Pint, Larastan, TypeScript y la compilación de Vite terminaron sin errores. OpenSpec validó los 15 elementos en modo estricto.

| Verificación | Qué se comprobó |
| --- | --- |
| [Pest · Autorización](../../../tests/Feature/Mcp/AuthorizationTest.php) | Fortify, primer ingreso, segundo factor, retorno exacto, PKCE S256, HTTP Basic, código de un solo uso, cancelación, caducidad, rotación de renovación y revocación por titular. |
| [Pest · Transporte](../../../tests/Feature/Mcp/ConnectorTest.php) | Descubrimiento, negociación, cinco herramientas de lectura, argumentos, identidad del token, restricciones, retiro de permisos, denegaciones y ausencia de secretos en la bitácora. |
| [Pest · Dominio](../../../tests/Feature/Mcp/ConsultationQueryTest.php) | Empresa, concesión individual, suplencia, paginación autorizada, proyección de campos, madurez cero, respaldo vencido, lectura documental y solicitudes de evidencia. |
| [Vitest](../../../tests/frontend/mcp.test.ts) | Búsqueda, destinos personales y categorías conocidas. |
| [Playwright](../../../tests/browser/mcp.spec.ts) | Escritorio y móvil, tema oscuro, revisión con axe, teclado, rechazo, autorización, canje, descubrimiento de herramientas y respuesta 401 tras revocar. Se interceptó la redirección sin enviar códigos al proveedor. |

## Revisión defensiva

Se amplía la [matriz de seguridad del proyecto](../../../docs/auditoria/seguridad.md) con los riesgos de delegar la lectura. Los controles seleccionados se contrastaron con [OWASP Top 10 de 2025](https://owasp.org/Top10/2025/), MITRE ATT&CK y [CIS Controls v8.1](https://www.cisecurity.org/controls/v8-1).

| Referencias | Evidencia de la medida | Pendiente en la instalación |
| --- | --- | --- |
| OWASP A01, A06, A07 · [T1078](https://attack.mitre.org/techniques/T1078/) · CIS 5, 6 | Autorización por cuenta y cliente, segundo factor, pruebas de revocación cruzada, baja, retiro de rol y sustitución vencida. | Aprobar usuarios, asistentes, categorías y revisión periódica de las autorizaciones. |
| OWASP A02, A04, A08 · [T1528](https://attack.mitre.org/techniques/T1528/) y [T1550.001](https://attack.mitre.org/techniques/T1550/001/) · CIS 3, 4, 6 | Servicio desactivado de origen, código y renovación de un solo uso, recurso y retorno validados, credenciales fuera del historial de la interfaz y claves efímeras de prueba. | Verificar TLS, proxy, custodia y rotación de secretos, redacción en registros de infraestructura y condiciones de cada proveedor. |
| OWASP A03, A05, A10 · CIS 16 | Composer validó el proyecto y no reportó avisos en el archivo bloqueado. Solo se admiten herramientas explícitas y filtros enteros. Los fallos de canje revierten la emisión. | Repetir el análisis sobre el artefacto de despliegue y comprobar límites de carga y recuperación. |
| OWASP A09 · CIS 8 | La bitácora registra el titular y la operación sin copiar los resultados ni argumentos libres. La prueba revisa que no persista el material de autorización. | Definir alertas, exportación y retención. |

Queda por realizar la aceptación de extremo a extremo con un dominio HTTPS y clientes reales de ChatGPT y Claude. Los ensayos locales no validan la conservación de datos, la disponibilidad de conectores en cada cuenta ni el comportamiento de los servicios externos. El texto documental, los archivos y cualquier escritura de negocio quedan fuera de esta entrega.
