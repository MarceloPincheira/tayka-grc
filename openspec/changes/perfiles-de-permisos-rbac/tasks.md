# Tasks

Plan de implementación tras la aprobación de la [propuesta](proposal.md). Aplicar las [decisiones de diseño](design.md) y las tres especificaciones. En cada tarea de comportamiento, escribir primero las pruebas de permiso y denegación, observar el fallo esperado, implementar y refactorizar en verde. Distinguir las pruebas de caracterización y regresión. Usar datos sintéticos y bases aisladas en contenedores. Registrar evidencia de cada grupo antes de marcarlo completo.

## 1. Comportamiento de partida y catálogo

- [x] 1.1 Caracterizar con Pest las 43 combinaciones actuales de AccessPolicy y sus restricciones. Comparar resultados de roles, concesiones, encargos, suplencias y auditor externo con los casos de Identidad y Riesgo.
- [x] 1.2 Documentar las equivalencias de los permisos anteriores y las entradas de servidor por operación. Validar con una prueba de arquitectura que toda ruta, descarga, herramienta o trabajo sensible tenga política o excepción técnica justificada.
- [x] 1.3 Definir códigos de producto, clases, ámbitos, requisitos y etiquetas. Verificar con Pest unicidad, dependencias sin ciclos, rechazo de códigos desconocidos y correspondencia con la [matriz CSV](matriz.csv).
- [x] 1.4 Incorporar tablas y restricciones de perfiles, versiones y permisos. Ensayar las migraciones dos veces en base aislada y comprobar que conservan todas las concesiones e identificadores históricos.
- [x] 1.5 Exponer P01 desde el rol `oficial`, instalar las cuatro plantillas P02 a P05 y definir P06 de lectura por auditoría. Verificar la matriz de los seis perfiles. Probar idéntico resultado tras reinstalar, sin nuevas cuentas ni concesiones y sin sobrescribir perfiles personalizados o retirados.

## 2. Creación y publicación de perfiles

- [x] 2.1 Separar la administración exclusiva del OSI del soporte técnico. Probar en Pest que técnicos, comité, suplentes y cuentas sin el rol no reciben datos administrativos por consulta, menú, directorio o URL ni pueden actuar por otro usuario.
- [x] 2.2 Implementar alta, copia y guardado de borradores. Cubrir en Pest nombres normalizados, reservados, copia sin beneficiarios, rechazo de copia o edición de P01 y P06 y edición concurrente con conflicto recuperable.
- [x] 2.3 Implementar publicación exclusiva del OSI, nueva versión y retiro. Probar rechazo de conjuntos vacíos, dependencias faltantes, cambios retroactivos y modificaciones de versiones ya publicadas.
- [x] 2.4 Implementar el catálogo y editor de Perfiles reutilizando el sistema de diseño. Comprobar con Vitest y Playwright P01 visible sin duplicar el rol, P06 limitado a auditoría, selección explícita, alcance compatible, filtros, orden, errores y navegación por teclado en escritorio y móvil.
- [x] 2.5 Documentar creación, duplicación, publicación y retiro en el manual de organización. Repetir en Playwright el ejemplo personalizado de revisión de evidencias y comprobar que publicar no produce acceso.

## 3. Autorización efectiva y compatibilidad

- [x] 3.1 Ampliar solicitudes para versión, tipo de concesión, ámbito y sustitución. Probar en PostgreSQL que una combinación incompatible, un objeto de otra empresa o una referencia sin tipo no generan concesión.
- [x] 3.2 Construir la proyección común de fuentes activas con fecha de referencia. Comparar con Pest listas y decisiones individuales para dos filiales, objetos homónimos, permisos repetidos, inicio inclusivo y término exclusivo.
- [x] 3.3 Incorporar la traducción acotada de concesiones históricas. Probar que conservan sus operaciones conocidas, que un código futuro no se hereda por administración y que las referencias ambiguas continúan bloqueadas.
- [x] 3.4 Implementar la vista previa exclusiva del OSI y la explicación de origen en Mis accesos. Verificar en Pest y Vitest que distingue facultades nuevas, repetidas y condicionadas sin devolver información de expedientes ni alterar la cuenta.
- [x] 3.5 Documentar el modelo y puntos de autorización en la arquitectura. Verificar los ejemplos con dos perfiles y una concesión directa, incluido el retiro de una sola vía.

## 4. Solicitudes, decisiones y cese

- [x] 4.1 Exigir un OSI habilitado para tramitar roles, perfiles y permisos individuales. Probar en Pest la pérdida de autoridad con el formulario abierto y el rechazo de intentos de asignar privilegios al crear cuentas desde soporte. Validar motivo, fechas, grupo confirmado, registros, requisitos y duplicados.
- [x] 4.2 Extender Privilege y la votación del comité. Probar que solo el OSI inicia cambios y que el comité solo vota la propuesta exacta sobre P01 o su titular. Verificar la exclusión del beneficiario y la denegación ante quórum insuficiente, verificación pendiente, pérdida de autoridad o aprobación propia.
- [x] 4.3 Implementar retiro y reemplazo con bloqueos e idempotencia. Probar en el instante de corte, antes y después, con dos decisiones concurrentes, expiración previa, revocación y reintento.
- [x] 4.4 Proteger recuperación de segundo factor, lectura externa, arranque, último oficial y suplencias. Incluir solicitudes futuras y pendientes en las pruebas de elegibilidad en ambos sentidos y probar que la consola y el arranque solo habilitan al OSI inicial o su recuperación excepcional si no queda uno habilitado.
- [x] 4.5 Adaptar traslado, baja y relevo de cargo. Probar que un traslado solicita revisión sin ampliar acceso y una baja obligatoria revoca vías activas, pendientes y futuras del grupo, preservando el historial y la autoría.
- [x] 4.6 Actualizar Accesos y el manual con solicitud, comparación y decisión. Verificar en Playwright que no hay rol ni alcance iniciales, los filtros mantienen el desplazamiento y un reemplazo conserva la versión original hasta su entrada en vigor.
- [x] 4.7 Incorporar la bitácora transaccional y avisos posteriores a la confirmación. Simular fallo de registro en Pest y comprobar reversión íntegra, ausencia de avisos y registro mínimo de denegaciones sensibles.
- [x] 4.8 Implementar la designación de P06 con empresa, auditoría y período con inicio y fin definidos. Probar en ambos órdenes los cruces de P06 con roles, perfiles, permisos individuales, encargos y suplencias, incluso en trámites pendientes o programados.
- [x] 4.9 Separar la vista del auditor de las acciones operativas del OSI. Verificar con Pest y Playwright que el OSI planifica, registra hallazgos y gestiona el seguimiento mientras el auditor solo consulta el expediente liberado, con denegación de escrituras incluso por lote o enlace directo.
- [x] 4.10 Documentar P01 y P06 en el manual de auditoría. Repetir el recorrido de ambos sobre la misma auditoría y verificar la revocación, el día final incluido y el bloqueo de expedientes fuera del alcance.

## 5. Controles, evidencias y documentación

- [x] 5.1 Aplicar P03 y las facultades adicionales de marcos, declaración, aplicabilidad, obligaciones, medidas y benchmarks. Probar separación entre gestión corporativa, evaluación por empresa y revisión independiente de pruebas.
- [x] 5.2 Aplicar los derechos del aportante por cargo, la revisión del OSI y la delegación personalizada a entregas, archivos, prórrogas y acciones masivas. Verificar con Pest y Playwright el ejemplo de un mes, la segregación, el relevo y la denegación fuera de registro.
- [x] 5.3 Separar autoría, revisión, aprobación, publicación y acceso a archivos en perfiles documentales creados por el OSI. Probar contra versiones anteriores, reglas de independencia, políticas, anexos, constancias externas y confirmaciones personales.
- [x] 5.4 Actualizar los manuales de controles y documentos. Contrastar los ejemplos de permisos mínimos con pruebas de interfaz que oculten las operaciones denegadas y expliquen sus estados.

## 6. Inventario, riesgos y gobierno

- [x] 6.1 Aplicar la administración de inventario de P01, la delegación local y los permisos corporativos de terceros. Probar fichas del mismo número y distinto tipo, vínculos en dos empresas, cambios de custodia y denegación de cambios globales a un gestor local.
- [x] 6.2 Incorporar P04 en escenarios, ciclos, simulaciones, tratamientos y excepciones. Verificar que el perfil básico no acepta riesgos ni resuelve decisiones del comité.
- [x] 6.3 Separar campos de avance, plazos, responsables, adjuntos y cierre en P05. Verificar en Pest que un cambio mixto denegado no se aplica parcialmente y que la corrección requiere verificación independiente.
- [x] 6.4 Integrar incidentes y hallazgos con los permisos de P01 y la delegación operativa. Contrastar en Pest la lectura de P06 y la designación externa. Denegar cambios por asistentes, trabajos diferidos y operaciones de gestión a ambos auditores.
- [x] 6.5 Integrar revisión por dirección, expedientes, actas y acuerdos. Probar autorización de cada fuente, firma por versión y quórum de comité sin ampliar las facultades de una suplencia.
- [x] 6.6 Incorporar las reglas de distribución, respuesta, biblioteca, compromisos y entrega. Probar que solo el remitente autorizado confirma el envío tras la descarga.
- [x] 6.7 Actualizar los manuales de inventario, riesgos, incidentes, terceros y gobierno. Repetir los recorridos con las plantillas indicadas y contrastar los controles permitidos y denegados.

## 7. Operaciones y privacidad

- [x] 7.1 Aplicar la delegación de continuidad a análisis de impacto, planes y simulacros. Probar separación de empresas y descargas de anexos y evidencias tras vencimiento.
- [x] 7.2 Separar la administración de capacitación y la participación individual. Probar que el participante solo accede a su material, respuestas y certificado autorizados y que el gestor no hereda nuevas facultades sobre expedientes.
- [x] 7.3 Separar ejecución y autorización de cambios en perfiles personalizados. Probar versiones, decisiones, pasos, reversión, independencia y cierre, incluida la denegación de una decisión sobre una versión sustituida.
- [x] 7.4 Separar tratamientos y expedientes de privacidad. Probar conservación sin acceso a expedientes y casos de derechos e incidentes entre dos tratamientos con autorización incompleta, incluidos respaldos y recuentos.
- [x] 7.5 Actualizar el manual operativo. Validar los ejemplos de delegación del OSI con recorridos Playwright de responsables y participantes.

## 8. Canales, panel y recertificación

- [x] 8.1 Integrar P02, alcance de indicadores, panel, navegación, búsqueda, historial, bitácora y Mi trabajo. Comparar en Pest y Playwright conteos, enlaces y fuentes antes y después de combinar permisos de empresas distintas.
- [x] 8.2 Aplicar reglas a avisos, chat, Slack y notas privadas. Verificar el historial de canales desactivados, destinatarios vigentes y denegación al abrir un aviso tras revocación.
- [x] 8.3 Adaptar Excel, incorporación del SGSI y procesamiento diferido. Probar titularidad del lote, permisos de cada módulo y empresa, correcciones, reversión, reintentos y expiración entre generación y descarga.
- [x] 8.4 Revisar MCP y asistencia local. Con pruebas de integración, verificar consentimiento, token, campos visibles, clasificación, permisos de cada origen y revocación entre propuesta y confirmación.
- [x] 8.5 Ampliar campañas con versiones, fuentes y acceso residual. Probar una retirada con una vía restante, un reemplazo insuficiente, la prohibición de autorrevisión y la decisión del comité limitada al asunto del OSI sin acceso a la campaña completa.
- [x] 8.6 Actualizar manuales de organización, gobierno e integraciones y la revisión de seguridad. Vincular cada control de OWASP, MITRE y CIS previsto en el diseño con una evidencia reproducible y sus límites.

## 9. Integración y salida controlada

- [x] 9.1 Comparar ambas decisiones en paralelo con casos sintéticos y medir consultas, paginación y tiempos. Verificar que una discrepancia sin resolver impide habilitar la capacidad y las plantillas que la requieren. Documentar diferencias previstas, reemisión por el OSI de trámites técnicos pendientes y bloqueo de permisos incompatibles de auditores.
- [x] 9.2 Ensayar en entorno aislado dos migraciones y la reversión antes y después de otorgar y revocar permisos. Comprobar que no reaparecen accesos, no se duplican perfiles y se conserva la historia.
- [x] 9.3 Ejecutar los [comandos de calidad](../../../README.md#comprobaciones-locales) en contenedores y las validaciones estrictas de ambos cambios OpenSpec. Adjuntar resultados y revisar el informe conjunto de los seis perfiles iniciales y los personalizados.
- [x] 9.4 Antes de cada commit revisar el contenido preparado y el mensaje por confidencialidad, ejecutar Larastan mediante el hook del proyecto y comprobar el resultado de la misma verificación en CI cuando esté disponible.
