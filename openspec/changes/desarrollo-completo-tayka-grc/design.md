# Design

## Context

El repositorio contiene la definición funcional y la arquitectura, pero todavía no una aplicación ni datos que migrar. La motivación y las capacidades están en [proposal.md](proposal.md); los detalles de negocio se sustentan en [el alcance funcional](../../../GRC-alcance-funcional.md) y las decisiones técnicas en [la arquitectura](../../../Tayka-GRC-arquitectura.md). El producto atiende a una organización, una o varias empresas y un único SGSI por instalación. Cada organización opera su propia instalación.

## Goals / Non-Goals

**Goals:**

- Dar una estructura técnica coherente a todas las capacidades, con trazabilidad de requisitos, permisos, decisiones históricas y pruebas.
- Permitir ejecutar los servicios de desarrollo de forma reproducible en contenedores y preparar una operación independiente del proveedor de nube.
- Preservar consistencia y autorización tanto en operaciones interactivas como en procesos diferidos, consultas, intercambios y descarga de archivos.
- Entregar una aplicación real y operable, con persistencia, recuperación, seguridad y pruebas acordes al alcance completo; los hitos son secuencias de construcción y no un MVP o demostración.

**Non-Goals:**

- Diseñar una plataforma multiarrendatario, un servicio central para múltiples organizaciones o una API REST paralela para la interfaz.
- Incorporar la integración futura de IA/MCP ni depender de ella para la operación. Tampoco se incluyen envíos automáticos de documentos a terceros ni las otras exclusiones de la propuesta.
- Resolver mediante suposiciones los campos y reglas que los documentos dejan abiertos, ni fijar un proveedor de almacenamiento, objetivos de recuperación o una topología de producción aún no acordados.

## Decisions

### Monolito modular y convenciones de Laravel

Un único despliegue de Laravel/PHP agrupa módulos por responsabilidad de negocio, con PostgreSQL compartido. Los límites siguen las capacidades de la propuesta y se integran mediante casos de uso y contratos explícitos. Los controladores reciben solicitudes; DTO de Spatie Laravel Data validan y delimitan entrada y salida; Policies autorizan; Actions coordinan casos de uso y transacciones; Services reúnen reglas compartidas; Eloquent, scopes y Query Objects resuelven consultas. Eventos y jobs ejecutan efectos diferidos tras confirmar la transacción. Los DTO de salida permiten generar tipos TypeScript mediante Spatie TypeScript Transformer.

Se priorizan las capacidades y convenciones nativas de Laravel frente a capas genéricas de repositorios o microservicios: el dominio comparte transacciones y una organización opera cada instalación. Las consultas complejas tienen Query Objects cuando los scopes no sean suficientes. Las entradas por web, comandos y tareas reutilizan los mismos casos de uso y controles.

### Presentación y servicios contenerizados

Vue 3, TypeScript e Inertia sirven la interfaz desde Laravel; PrimeVue Community aporta componentes y Chart.js los gráficos. Tailwind CSS es la base de estilos de la aplicación y se integra con PrimeVue usando versiones y configuración compatibles; las pruebas de interfaz deberán verificar componentes, estilos y adaptación a pantalla. Inertia evita mantener una API independiente para la propia interfaz. La elegibilidad y gestión de licencia de PrimeVue corresponden a cada organización.

Docker Compose coordina contenedores separados para aplicación web, PostgreSQL, Redis de caché, Redis de colas, workers de Horizon y Scheduler; las herramientas de frontend también corren en contenedores. La caché puede vaciarse sin afectar trabajos ni datos. Las colas cuentan con persistencia y configuración que evita expulsar trabajos; Scheduler evita ejecuciones duplicadas. Como alternativa, compartir Redis para ambos usos simplificaría infraestructura, pero aumenta el riesgo de que presión de caché afecte la cola. El proveedor y empaquetado de producción siguen abiertos.

### Identidad, permisos y ámbitos

Fortify provee autenticación local y TOTP obligatorio para todos, con códigos de recuperación de un solo uso y restablecimiento administrativo auditado. Spatie Laravel Permission administra roles y permisos organizacionales; Policies aplican condiciones por operación y recurso, incluida segregación, delegación vigente y alcance temporal. Las consultas, buscador, exportaciones, jobs y descargas respetan las mismas restricciones. Un filtro por empresa no concede permisos, y una persona tiene cuenta independiente de su ficha y empresa contratante.

La baja revoca sesiones, accesos temporales y suplencias de todo el grupo y conserva autoría e historia. El superadministrador inicial se desactiva al completar el arranque y su recuperación excepcional vía Artisan es temporal y auditada. La administración técnica no concede acceso funcional ni autoelevación. El auditor externo recibe una cuenta individual de solo lectura, restringida a período y alcance. Las decisiones de acceso se comprueban al ejecutar cada operación, no solo al programar su vencimiento. Como alternativa, usar solo roles sin Policies no expresaría estas condiciones particulares ni protegería exportaciones y procesos diferidos.

### Modelo corporativo e historia

Las entidades de control, riesgo y acción tienen identidad única corporativa; relaciones separadas representan empresas, alcances, vigencias, responsables y versiones. Se guardan versiones de catálogos y documentos y el estado que fundamenta cada evaluación o decisión. Una acción puede originarse sin riesgo y vincularse a varios sin duplicarse; su efecto se evalúa independientemente por riesgo.

Implementación y verificación son estados distintos. Las agregaciones corporativas usan el conjunto completo de filiales aplicables, aun con filtros de presentación; el detalle siempre respeta permisos. La pérdida del último respaldo suficiente cambia la verificación a pendiente sin alterar implementación ni recalcular el riesgo residual histórico. Mantener historia y vínculos explícitos permite reconstruir decisiones; sustituir valores en sitio o derivar el riesgo actual automáticamente borraría ese contexto.

### Documentos, bitácora y consistencia

PostgreSQL guarda metadatos, versiones, relaciones, decisiones y auditoría; un bucket privado guarda el contenido. Cada versión conserva identificador de objeto, autor, tamaño, tipo y huella SHA-256. La descarga comprueba autorización vigente; las comunicaciones y objetos se protegen en tránsito y reposo. Las correcciones crean una versión nueva y no alteran la versión usada por una decisión anterior.

Como diseño propuesto para la frontera entre base y bucket, registrar la carga pendiente, verificar el objeto y su huella y confirmar versión y bitácora en una transacción; una conciliación detecta cargas incompletas u objetos sin referencia. Solo versiones confirmadas respaldan evaluaciones. PostgreSQL no comparte transacción con el bucket, por lo que tratar ambos como una operación atómica sin conciliación podría dejar referencias inconsistentes. Los cambios críticos y su auditoría se confirman o revierten juntos; las notificaciones salen después de confirmar y pueden reintentarse sin repetir la operación.

### Procesos asíncronos y canales

Laravel Queues con Redis y Horizon ejecutan trabajos; Scheduler programa revisiones, vencimientos y recordatorios; Notifications conserva la bandeja en PostgreSQL sin exigir correo. Los trabajos se diseñan para reintentos idempotentes: una solicitud por período y responsable, un aviso por vencimiento y destinatario, y seguimiento de cargas y filas procesadas. Exportaciones y paquetes vuelven a verificar permisos en la descarga; generar un ZIP no confirma el envío. Las condiciones temporales no dependen de que el scheduler se ejecute a tiempo.

Chat y Slack se configuran por empresa; si se desactiva chat, su historial autorizado queda de solo lectura. Las notas privadas del oficial no se publican en canales compartidos. Esto preserva los canales definidos sin imponer correo ni otorgar acceso a terceros por el uso de un canal externo.

### Calidad y evolución

Pest, Pint y Larastan verifican PHP; Vitest y Playwright cubren interfaz y flujos; GitHub Actions ejecuta las comprobaciones con Gitleaks y Dependabot para secretos y dependencias. La cobertura enlaza cada función 01–28 con especificaciones y pruebas, y prioriza permisos, segregación, historial y transacciones. La revisión asistida por IA es bajo demanda y separada de la futura integración del producto. En lugar de concentrar las pruebas al final, se ejecutan al construir cada capacidad y de nuevo en flujos integrados.

El hook de Git del proyecto exige Larastan antes de cada commit, mediante el servicio `web` de Compose, y falla si no se puede analizar. Antes de que exista Laravel y sus dependencias, bloquea commits; al preparar el proyecto deben instalarse Larastan y las dependencias de desarrollo, y verificarse tanto los commits válidos como los bloqueos. La CI debe ejecutar el mismo análisis, pues los hooks locales no garantizan su aplicación en otros clones.

### Validación de seguridad

La [matriz de seguridad](seguridad-validacion.md) mapea las diez categorías de OWASP Top 10:2025 a controles y comprobaciones; usa MITRE ATT&CK para seleccionar amenazas pertinentes y escenarios defensivos; y documenta salvaguardas CIS Controls v8.1 aplicables al desarrollo y a la operación de Tayka GRC. ASVS es referencia opcional de requisitos verificables, sin declarar un nivel de conformidad. La revisión de infraestructura depende de las decisiones de despliegue; cada resultado debe tener evidencia, versión y responsable. Las pruebas sin ejecutar permanecen pendientes. Esto es independiente del módulo de marcos que administran las organizaciones usuarias.

## Risks / Trade-offs

- [Diferencias entre implementación por filial y cálculo corporativo] → Probar denominadores completos, filtros autorizados y estados de implementación y verificación por separado.
- [Condiciones de acceso omitidas en rutas no interactivas] → Reutilizar casos de uso y Policies, comprobar vigencia en ejecución y descarga, y probar comandos, colas, búsqueda y exportaciones.
- [Pérdida de trazabilidad ante fallo o reintento] → Transacciones para operación y bitácora; despacho posterior a confirmación; idempotencia y pruebas de fallos.
- [Desincronización entre objetos y metadatos] → Estado pendiente, comprobación de integridad, conciliación y restauración conjunta probada.
- [Desfase o interrupción de colas y scheduler] → Aislar caché y cola, persistir trabajos, impedir duplicados y supervisar tiempos, reintentos y fallos; la expiración de permisos se comprueba en línea.
- [Vacíos o ambigüedad funcional] → Mantener trazabilidad a las fuentes, registrar decisiones abiertas y no marcar una función como completa sin sus escenarios y pruebas verificadas.
- [Volumen de un cambio transversal amplio] → Construir por dependencias y comprobar integraciones, conservando explícitamente las 28 funciones como alcance del resultado.

## Migration Plan

1. Preparar contenedores, migraciones, convenciones y automatización de calidad; fijar versiones compatibles antes de implementarlas. No hay datos de aplicación existentes que migrar.
2. Establecer identidad, organización, autorización, bitácora, almacenamiento versionado, colas, scheduler y bandeja. Incorporar módulos y sus intercambios siguiendo sus dependencias y verificando cada regla transversal.
3. Ejecutar las migraciones de esquema como parte del despliegue, iniciar los servicios y comprobar conectividad, permisos y procesamiento de trabajos. El mecanismo concreto de despliegue y reversión de versiones queda sujeto a la infraestructura que se elija.
4. Antes de cambios posteriores con impacto en datos, disponer de respaldo coordinado de PostgreSQL y objetos; verificar regularmente que la restauración conjunta reconstruye referencias y versiones. La retención, frecuencia y objetivos de recuperación requieren definición operativa.
5. Si una entrega falla, detener o revertir la versión de aplicación y procesadores según el procedimiento elegido; cuando una migración no sea reversible sin pérdida, restaurar conjuntamente base y objetos desde un respaldo verificado conforme al plan de continuidad. Evaluar trabajos pendientes para evitar repetir efectos ya confirmados.

## Open Questions

- ¿Qué proveedor de bucket, ambientes, red, gestión de secretos, monitoreo y estrategia concreta de despliegue se usarán? Se decidirán antes de configurar la operación correspondiente.
- ¿Qué retención, frecuencia de respaldos, objetivos de recuperación, capacidad de workers, reintentos y alertas requiere la instalación? Deben definirse para la operación y probarse.
- ¿Cuáles son las versiones compatibles de plataforma y dependencias, y cómo se gestionará la custodia y caducidad de la recuperación de emergencia?

El propietario confirmó tres catálogos independientes de áreas, cargos y funciones con asignaciones por empresa y vigencia. [Organización y accesos](specs/organizacion-accesos/spec.md) especifica el historial. También confirmó los campos de SoA y matriz legal de [Marcos y cumplimiento](specs/marcos-cumplimiento/spec.md). Estas decisiones resuelven los puntos abiertos de las fuentes originales. Sigue pendiente el cómputo del voto del candidato a suplente hasta que se presente el caso. Se mantiene la unanimidad acordada.
