# Tasks

Las tareas cubren la aplicación real y operable con sus 28 funciones y procesos transversales; su orden indica dependencias, no una demo, un MVP ni una reducción del alcance. Cada capacidad requiere su interfaz, persistencia real, autorización, manejo de fallos, pruebas y documentación pertinentes: las simulaciones o datos de prueba no sustituyen su implementación. Cada tarea incluye su comprobación. Antes de implementar la parte afectada, deben acordarse con el usuario los campos de SoA y matriz legal y la separación de los catálogos de áreas, cargos y funciones. El voto del candidato a suplente queda aplazado hasta que se presente el caso, según el documento funcional: no se debe inventar una regla.

## 1. Preparación y calidad

- [x] 1.1 Fijar versiones compatibles de PHP, Laravel, Vue, TypeScript y dependencias acordadas; verificar su instalación reproducible y registrar versiones.
- [x] 1.2 Crear el monolito modular Laravel e integrar Inertia, Vue, Tailwind CSS, PrimeVue Community y Chart.js; verificar instalación, compilación de frontend y compatibilidad de estilos en componentes.
- [x] 1.3 Configurar PostgreSQL, Redis de caché y Redis de colas separados, servicio `web`, Horizon y Scheduler en Compose; verificar arranque, página servida, persistencia y conexión entre servicios.
- [ ] 1.4 Instalar y configurar Pest, Pint, Larastan, Vitest y Playwright; ejecutar sus comandos en contenedores y comprobar que el hook ejecuta Larastan y bloquea un commit con errores o sin analizador disponible.
- [ ] 1.5 Configurar GitHub Actions, Gitleaks y Dependabot; ejecutar Larastan en CI con la configuración del hook, verificar el pipeline y documentar los comandos locales equivalentes.
- [ ] 1.6 Completar AGENTS.md con las convenciones Laravel, DTO, Policies, Actions, Eloquent y Query Objects acordadas; verificar que mantiene las preferencias existentes y describe los comandos aplicables.
- [ ] 1.7 Ampliar la matriz de trazabilidad existente para enlazar cada función 01–28 a requisitos, tareas y pruebas; verificar sus entradas y actualizar resultados al completar cada módulo.

## 2. Identidad, organización y autorización (01, 12, 15)

- [ ] 2.1 Implementar fichas personales, cuentas y relaciones de empresa independientes; probar que un traslado conserva cuenta, historia y rol mientras se revisan asignaciones.
- [ ] 2.2 Acordar con el usuario la separación de catálogos de áreas, cargos y funciones antes de construir esa parte; verificar que la decisión y sus consecuencias quedan registradas en las especificaciones.
- [ ] 2.3 Implementar áreas, cargos, funciones y asignaciones con vigencias según la decisión documentada; probar cambios de titular sin pérdida de historia.
- [ ] 2.4 Implementar baja laboral global y revocación de sesiones, accesos, permisos temporales y suplencias; probar conservación de autoría y señalización de tareas pendientes.
- [ ] 2.5 Configurar Fortify con TOTP obligatorio, códigos de recuperación de un uso y restablecimiento administrativo auditado; probar primer ingreso, recuperación y reutilización rechazada.
- [ ] 2.6 Implementar roles organizacionales y Policies por acción, recurso y alcance; probar que una empresa contratante o filtro no concede permisos y que el administrador técnico no se autoeleva ni accede por su cargo.
- [ ] 2.7 Implementar superadministrador de arranque desactivable y recuperación excepcional, temporal y auditada mediante Artisan; probar desactivación y caducidad.
- [ ] 2.8 Implementar solicitudes y reglas de autorización de privilegios por el oficial y comité; probar denegación sin aprobación usando decisiones controladas y completar la integración del comité en 8.7.
- [ ] 2.9 Implementar accesos temporales y concesiones externas pendientes de verificación; probar expiración sin depender del scheduler y aprobación Slack que no implica concesión efectiva.

## 3. Integridad, almacenamiento y trabajos

- [ ] 3.1 Implementar bitácora de actor, acción, objeto, fecha, resultado y cambios, además de consultas sensibles, descargas, exportaciones y permisos; probar que un fallo de bitácora revierte una operación crítica.
- [ ] 3.2 Implementar cargas a almacenamiento privado con metadatos, huella, estados pendiente y confirmado y conciliación; probar cargas interrumpidas, integridad y que solo versiones confirmadas respaldan evaluaciones.
- [ ] 3.3 Aplicar autorización vigente y protección en tránsito y reposo para archivos; probar que una exportación solicitada con permiso válido se deniega si caduca antes de la descarga.
- [ ] 3.4 Despachar notificaciones después de confirmar transacciones e implementar reintentos idempotentes; probar que un aviso fallido no repite una aprobación ni su bitácora.
- [ ] 3.5 Configurar persistencia de colas, política que evite expulsión de trabajos y acceso restringido a Horizon; probar que vaciar caché mantiene trabajos y datos.
- [ ] 3.6 Configurar Scheduler contra ejecuciones duplicadas y documentar supervisión de colas; probar ejecución y reintento sin duplicar trabajos programados.

## 4. Inventarios, relaciones y responsables (02–04, 10, 11, 14)

- [ ] 4.1 Implementar activos de información y sistemas con propietario, custodio, sensibilidad, criticidad y servicios; probar relaciones y consulta autorizada.
- [ ] 4.2 Implementar ficha común de proveedor y relaciones contractuales por empresa con vigencia, criticidad y evidencias; probar término en una filial sin afectar otra.
- [ ] 4.3 Implementar clientes e integraciones con entidad, servicio, API, entorno, datos, operaciones y permisos expuestos; probar consulta por integración.
- [ ] 4.4 Implementar recorrido de dependencias entre procesos, clientes, servicios, activos y proveedores; probar que se muestran impactos y causa del vínculo.
- [ ] 4.5 Implementar RACI sobre actividades y sus activos, proveedores y clientes; probar conservación y consulta de cada responsabilidad.
- [ ] 4.6 Implementar guardias, suplentes y escalamiento por servicio, gravedad y turno; probar consulta de turnos históricos y completar su enlace con incidentes en 7.6.

## 5. Marcos, alcance y cumplimiento (05–09, 13, 19–21)

- [ ] 5.1 Implementar catálogos y ediciones ISO 27001, separando requisitos y Anexo A; probar que una evaluación histórica conserva su edición.
- [ ] 5.2 Incorporar orientación ISO 27002 vinculada a medidas y responsables; probar que la orientación no duplica controles y completar vínculos documentales en 6.1.
- [ ] 5.3 Implementar CIS Controls por edición, grupo y alcance; probar avance sobre salvaguardas seleccionadas y visualización de excluidas.
- [ ] 5.4 Implementar resultados CIS Benchmarks con tecnología, activo, perfil, versión, fecha y fuente; probar carga manual y clasificación de resultados.
- [ ] 5.5 Implementar madurez por control con niveles de 0 a 5, brecha, justificación y evidencia; probar radar y exclusión de controles no evaluados del promedio.
- [ ] 5.6 Implementar alcance del SGSI, procesos, partes interesadas, exclusiones justificadas e identidad corporativa de controles; probar consulta por empresa sin duplicar el control.
- [ ] 5.7 Acordar con el usuario los campos de la SoA y la matriz legal antes de construir esas partes; verificar que las decisiones y criterios de aceptación están documentados.
- [ ] 5.8 Implementar SoA y vista de obligaciones con sus campos acordados, vínculos y filtros de país, empresa y alcance; probar decisiones y filtros por filial.
- [ ] 5.9 Implementar correspondencias entre controles y reglas de reutilización por período y alcance; probar reglas con respaldos controlados y completar integración documental en 6.6.
- [ ] 5.10 Implementar seguimiento manual y matriz con controles en filas, empresas o alcances en columnas y estados por celda; probar cobertura de cuatro de cinco filiales con filtro y permisos restringidos.

## 6. Documentos y evidencias (22–24)

- [ ] 6.1 Implementar ciclo documental y aprobaciones según tipo, con versiones históricas y enlaces a ISO 27002; probar que una corrección no cambia el vínculo de una evaluación anterior.
- [ ] 6.2 Implementar solicitudes individuales, agrupadas y periódicas por responsable y período; probar que un reintento no duplica tareas y que cada evidencia conserva su estado.
- [ ] 6.3 Implementar revisión por evidencia y observaciones; probar que al observar dos de diez las otras ocho permanecen aprobadas.
- [ ] 6.4 Implementar segregación configurable por empresa para evidencia y prórroga, incluida suplencia; probar que el solicitante no se autoaprueba cuando rige la regla predeterminada.
- [ ] 6.5 Implementar compromisos, plazos, prórrogas aprobadas y avisos al oficial; probar que una promesa no cambia el plazo ni avisa automáticamente a la jefatura.
- [ ] 6.6 Integrar evidencias con correspondencias y recalcular suficiencia por control, período y filial; probar rechazo de respaldos insuficientes y que al vencer el último respaldo se conserva implementación y la verificación pasa a pendiente.
- [ ] 6.7 Implementar aviso de políticas al aprobar, destinatarios y confirmación por versión configurable; probar que la versión vigente anterior sigue accesible hasta la entrada en vigor de la nueva.
- [ ] 6.8 Implementar inicio individual del plazo al estar publicada, vigente y disponible la política; probar acceso tardío y constancias externas para personas sin cuenta.

## 7. Riesgos, acciones e incidentes (16, 17, 25–27)

- [ ] 7.1 Implementar matriz de riesgos y evaluaciones inherentes y residuales con escala, fecha, justificación y controles; probar consulta histórica y conservación del residual al vencer evidencia.
- [ ] 7.2 Implementar simulación en borradores aislados; probar que no cambia la evaluación vigente, no envía al comité ni crea planes automáticamente.
- [ ] 7.3 Implementar aceptación y excepciones con límites, controles compensatorios y revisión; probar aviso por vencimiento o cambio de condiciones y ausencia de renovación automática; integrar aprobación del comité en 8.7.
- [ ] 7.4 Implementar plan de tratamiento y acciones con identidad única, responsable, plazo, avance y evidencias; probar acción originada en hallazgo sin riesgo asociado.
- [ ] 7.5 Vincular una acción a varios riesgos y otros orígenes manteniendo una sola identidad; probar evaluación independiente del efecto en cada riesgo y consulta de impacto de control compartido.
- [ ] 7.6 Implementar incidentes con riesgos, evidencias y medidas; probar la consulta de sus relaciones y de la guardia histórica.
- [ ] 7.7 Implementar auditorías, hallazgos y no conformidades con evidencias y acciones; probar trazabilidad del hallazgo a una acción posteriormente vinculada a riesgos.
- [ ] 7.8 Implementar acceso individual de lectura para auditor externo de certificación, restringido por período y alcance; probar vencimiento y ausencia de acceso implícito para consultores y proveedores.

## 8. Comité y suplencias

- [ ] 8.1 Implementar agenda editable con asuntos pendientes, vencidos y elevados desde riesgos, hallazgos o controles; probar que asuntos postergados pasan a la próxima sesión con su origen.
- [ ] 8.2 Implementar quórum, mayorías por acuerdo, votación urgente en bandeja y registro de votos y resultados; probar plazos, inclusión del resultado en la próxima acta y seguimiento de acciones.
- [ ] 8.3 Implementar actas con asistencia, deliberaciones, revisión y firmas sobre una versión; probar que una vez oficializadas son de solo lectura y las correcciones usan enmiendas.
- [ ] 8.4 Implementar suplencia programada con persona, permisos y período; probar retiro de permisos y entrega de informe al titular al finalizar.
- [ ] 8.5 Implementar suplencia de emergencia con unanimidad, votos registrados y exclusión del oficial impedido; probar persona, permisos y duración aprobados por unanimidad.
- [ ] 8.6 Mantener pendiente el cómputo del voto de un candidato integrante del comité hasta acordarlo al presentarse el caso; verificar que no se decide automáticamente y se conserva la unanimidad acordada.
- [ ] 8.7 Integrar las decisiones del comité con los cambios de privilegios del oficial y las excepciones; probar aprobación y denegación de ambas operaciones según las decisiones registradas.

## 9. Comunicaciones y búsqueda

- [ ] 9.1 Implementar bandeja persistente para avisos, solicitudes, votos y aprobaciones sin servidor de correo; probar entrega autorizada y plazos.
- [ ] 9.2 Implementar configuración de chat, Slack, ambos o ninguno por empresa y enlaces a registros; probar historial de chat autorizado en solo lectura después de desactivarlo.
- [ ] 9.3 Implementar enlaces de Slack para compromisos y recordatorios sin atribuirles concesión automática de permisos; probar que una aprobación externa sigue pendiente de verificación.
- [ ] 9.4 Implementar notas privadas del oficial conservando autoría; probar que no aparecen en chat ni Slack.
- [ ] 9.5 Implementar búsqueda aproximada con límites por permiso y alcance; probar que resultados restringidos no se revelan y que las consultas sensibles quedan auditadas.

## 10. Debida diligencia y terceros (18)

- [ ] 10.1 Implementar cuestionarios recibidos y solicitados con comparación de preguntas; probar detección de nuevas, modificadas e iguales y borrador de respuestas anteriores.
- [ ] 10.2 Implementar biblioteca de respuestas aprobadas por ámbito y vínculos a respaldos; probar que un respaldo cambiado o vencido exige revalidación y avisa al responsable.
- [ ] 10.3 Distribuir preguntas y plazos a áreas y señalar discrepancias comparables; probar revisión del conjunto por el oficial antes de exportar.
- [ ] 10.4 Preparar paquetes por destinatario con filtros, copias con datos ocultos e índice por requisito; probar que los originales permanecen intactos y se incluyen solo archivos autorizados.
- [ ] 10.5 Registrar envío confirmado por el área, destinatario, versiones y autorización; probar que generar o descargar el ZIP mantiene el envío pendiente.
- [ ] 10.6 Implementar preparación desde entrega anterior, identificación de versiones y alertas por cambio o invalidación; probar trazabilidad de destinatarios y evidencias a actualizar.
- [ ] 10.7 Vincular respuestas a acciones existentes o crear nuevas y conservar fechas externas separadas del plazo interno; probar alerta al oficial cuando se afecta un compromiso con tercero.

## 11. Intercambio Excel

- [ ] 11.1 Implementar plantillas de mapeo por empresa; probar que la exportación autorizada conserva nombres y orden de columnas.
- [ ] 11.2 Implementar coincidencias por identificador corporativo y confirmación para código local o descripción; probar agrupación sin perder vínculos.
- [ ] 11.3 Implementar vista previa, corrección individual y masiva por filas seleccionadas, revalidación y carga parcial; probar corrección masiva, descarga de rechazos con motivo y recarga.
- [ ] 11.4 Implementar actualización incremental con selección de cambios y conservación de ausentes; probar visualización de antes y después e idempotencia de filas procesadas.
- [ ] 11.5 Implementar reversión auditada de importaciones; probar que protege ediciones posteriores sobre los registros cargados.
- [ ] 11.6 Conectar importación de Benchmarks y exportaciones de los módulos aplicables; probar que mantienen las validaciones y permisos correspondientes.

## 12. Dirección e integración (28)

- [ ] 12.1 Implementar panel configurable con filtros por empresa, país, alcance y período; probar acceso al detalle limitado a los registros autorizados.
- [ ] 12.2 Incorporar indicadores de riesgos, controles, incidentes, hallazgos, cobertura por filial y grupo, verificación y evolución; probar denominador corporativo, evidencia vencida y residual histórico.
- [ ] 12.3 Implementar indicadores de desempeño y riesgo, objetivos y resultados clave por empresa, con umbrales opcionales; probar persistencia y filtros.
- [ ] 12.4 Incorporar estado de acciones y compromisos externos; probar que el panel conserva la fecha externa al reprogramar el plazo interno.
- [ ] 12.5 Ejecutar pruebas integradas que recorran control, solicitud de evidencia, vencimiento, riesgo, acción y panel; verificar resultados, historia y restricciones entre módulos.
- [ ] 12.6 Revisar la matriz de trazabilidad 01–28 contra especificaciones y pruebas ejecutadas; verificar que cada función y proceso transversal tiene evidencia de cumplimiento.

## 13. Preparación operativa y restauración

- [ ] 13.1 Definir con el usuario proveedor, ambientes, secretos, red, monitoreo y estrategia de despliegue antes de configurar la instalación; verificar que las decisiones quedan documentadas.
- [ ] 13.2 Definir retención, frecuencia de respaldo, objetivos de recuperación, capacidad de workers, reintentos y alertas; verificar que existen criterios operativos aprobados para la instalación.
- [ ] 13.3 Preparar el procedimiento de despliegue, migraciones y reversión acordado; comprobar arranque de servicios, conectividad y procesamiento después de aplicarlo en un entorno de prueba.
- [ ] 13.4 Preparar respaldo coordinado de PostgreSQL y objetos y documentar la recuperación; verificar con una restauración conjunta que versiones y referencias son consistentes.
- [ ] 13.5 Probar recuperación ante una entrega fallida y tratamiento de trabajos pendientes según el procedimiento acordado; verificar que no se duplican efectos ya confirmados.

## 14. Validación de seguridad de Tayka

- [ ] 14.1 Completar el modelo de amenazas de autenticación, permisos, documentos, trabajos y conexiones externas; vincular técnicas MITRE ATT&CK aplicables con prevención, detección y pruebas, y verificar su revisión por los responsables.
- [ ] 14.2 Aplicar la matriz OWASP Top 10:2025 a las diez categorías; ejecutar y registrar pruebas de autorización, sesiones, validación de entradas, configuración, integridad, registros y fallos en los módulos correspondientes.
- [ ] 14.3 Seleccionar salvaguardas CIS Controls v8.1 aplicables al desarrollo y operación de Tayka, distinguiéndolas del catálogo para sus usuarios; verificar responsables, evidencias y excepciones documentadas.
- [ ] 14.4 Revisar dependencias, secretos, imágenes y configuración de servicios; verificar que las alertas aplicables se evalúan, corrigen o aceptan con decisión y seguimiento documentados.
- [ ] 14.5 Ejecutar las comprobaciones defensivas aplicables de ATT&CK y revisar configuraciones de infraestructura según el entorno elegido; registrar versión, entorno, fecha, resultado y evidencia en la matriz de seguridad.
- [ ] 14.6 Revisar resultados y pendientes antes de una entrega; verificar que no se declara una prueba no ejecutada como cumplida y que los riesgos residuales tienen responsable y decisión registrada.
