# Operación de Tayka GRC

## Límites del entorno comprobado

El 20 de diciembre de 2026 se probó la instalación local en Docker Compose, Linux arm64. El código y las dependencias de desarrollo se montan en los contenedores. El [servidor local](../compose.yaml) escucha en `127.0.0.1`. Usa el puerto 8080 por defecto. Si cambias `APP_PORT`, ajusta también `APP_URL` y los enlaces locales de esta guía. Las conexiones a PostgreSQL y Redis son internas. Consulta el [primer arranque y el alta del oficial](../README.md#primer-arranque-local).

Las decisiones de infraestructura siguen abiertas. Antes de asignar un entorno de producción se necesita confirmar los siguientes puntos con los responsables de la instalación.

| Decisión | Datos que debe aportar la instalación | Estado |
| --- | --- | --- |
| Proveedor y entornos | Regiones, separación de desarrollo, pruebas y producción, residencia de datos, red y entrada HTTPS | Pendiente |
| Identidad y claves | Custodia de secretos, acceso del operador a Artisan, rotación de claves y recuperación de claves históricas | Pendiente |
| Documentos | Bucket privado, versionado, política de acceso, cifrado, restauración y eliminación | Pendiente |
| Continuidad | Frecuencia, retención y ubicación de copias, pérdida de datos tolerable (RPO) y plazo máximo para recuperar el servicio (RTO) | Pendiente |
| Capacidad | Concurrencia, memoria y tiempos de trabajos, reintentos operativos, pruebas de carga y responsables del soporte operativo | Pendiente |
| Entrega | Aprobación de la versión, construcción del artefacto, firma, promoción, reversión y monitoreo | Pendiente |

El despliegue de producción debe entregar HTTPS al servidor de la aplicación o terminar TLS en un proxy expresamente identificado y confiable. La aplicación rechaza HTTP en producción, no acepta que el cliente declare por sí solo el protocolo y exige una conexión segura al endpoint configurado para almacenamiento. La configuración local guarda objetos privados cifrados en disco. Está disponible el adaptador S3, cuya conexión y permisos se deben validar contra el proveedor elegido. Conservar las claves necesarias para leer documentos y TOTP junto al plan de recuperación, con custodia separada de las copias de datos.

## Operación local

Haz una copia de PostgreSQL, los archivos privados y la configuración. Conserva las claves por separado y registra la revisión de Git y las imágenes actuales. Detén el tráfico y las escrituras antes de cambiar de versión. Conserva los volúmenes durante toda la actualización.

```mermaid
flowchart TD
    accTitle: Cuándo reiniciar la aplicación
    accDescr: Tras preparar el respaldo, detener las escrituras y migrar, verifica el esquema, el historial y los accesos que hayan cambiado. Ante cualquier fallo conserva la pausa. Si todo está correcto, reinicia y comprueba los servicios.
    A["Preparar respaldo"] --> B["Detener tráfico,<br/>escrituras y procesos"]
    B --> C["Actualizar y migrar"]
    C --> D{"¿Pasaron las<br/>comprobaciones?"}
    D -->|No| E["Investigar<br/>sin reiniciar"]
    D -->|Sí| F["Reiniciar<br/>y probar"]
```

### 1. Detener la aplicación y aplicar la actualización

Desde la raíz del proyecto, detén los tres procesos de Laravel. Con los archivos de la revisión elegida, reconstruye las imágenes, instala las dependencias bloqueadas y aplica las migraciones. Si falla un comando, detente y revisa el error antes de continuar.

```sh
docker compose stop web horizon scheduler
docker compose --profile tools build --pull web postgres queue node browser
docker compose up -d --wait postgres cache queue
docker compose run --rm --no-deps web composer install --no-interaction --prefer-dist
docker compose run --rm -T node sh bin/install-frontend
docker compose run --rm -T node node --run build
docker compose run --rm --no-deps web php artisan migrate
```

### 2. Verificar antes de reanudar las escrituras

Con PostgreSQL y Redis activos, usa contenedores temporales para revisar las migraciones y la [integridad del historial](auditoria/integridad-eventos.md#comprobaciones-periódicas-y-restauración).

```sh
docker compose run --rm --no-deps -T web php artisan migrate:status
docker compose run --rm --no-deps -T web php artisan tayka:verificar-eventos
```

Al migrar permisos, completa también la [verificación de accesos](#activación-controlada-de-los-permisos). Si hay migraciones pendientes o falla una comprobación, mantén la aplicación detenida e investiga el resultado.

### 3. Reiniciar y comprobar los servicios

```sh
docker compose up -d --wait web horizon scheduler
docker compose ps
docker compose exec web php artisan horizon:status
docker compose exec web php artisan schedule:list
docker compose exec web php artisan queue:failed
```

Abre [el acceso local](http://localhost:8080/login), prueba el segundo factor y revisa la bandeja. Si falla el arranque, detener las escrituras, conservar logs, versión y copia previa. Verificar compatibilidad del esquema antes de volver al código anterior. Si ya no es compatible, preparar una restauración en una base y almacenamiento separados, verificarla y redirigir el servicio solo después de reconciliar cambios posteriores. Evitar revertir migraciones de datos a ciegas.

## Perfil y notificaciones

Pulsa tu nombre al pie del menú para abrir [Mi perfil](http://localhost:8080/perfil). En móvil, abre primero el menú. Bajo el título aparecen tus roles en la plataforma o el aviso **Sin rol asignado**. El nombre visible pertenece a la cuenta. El correo de inicio de sesión es de solo lectura y la ficha de Organización se administra por separado.

En **Apariencia**, elige **Claro**, **Oscuro** o **Sistema**. También puedes hacerlo desde el botón junto a la campana en cualquier módulo. La opción se guarda en tu cuenta sin necesidad de pulsar Guardar. **Sistema** es la opción inicial y sigue los cambios de cada dispositivo. Si cambiaste de cuenta en otra pestaña, recarga la anterior antes de elegir un tema.

- **Foto de perfil.** Elige una imagen JPEG o PNG de hasta 2 MB y 4096 píxeles por lado. Comprueba el recorte central y pulsa **Guardar foto**. Al eliminarla vuelves a ver tus iniciales. Solo el titular puede consultar la imagen. La aplicación conserva una miniatura JPEG de hasta 320 × 320 en la base de datos. La tabla se crea con las migraciones habituales.
- **Contraseña.** Indica la actual y confirma una nueva. Al guardar se renueva tu sesión y se cierran las demás. Conservas el segundo factor y los códigos de recuperación sin usar.
- **Cambiar autenticador.** En **Seguridad**, pulsa **Cambiar autenticador** y confirma tu contraseña con el código de la aplicación actual. Si perdiste el dispositivo, elige **Usar un código de recuperación**. Ese código se consume al mostrar el QR, incluso si cancelas después.
- Escanea el QR con la nueva aplicación o introduce la clave manualmente. Confirma con los seis dígitos de esa aplicación antes de diez minutos. Hasta entonces el autenticador anterior sigue funcionando. Si caduca la solicitud, inicia otra.
- Al confirmar, Tayka GRC cierra las demás sesiones e invalida el autenticador y los códigos antiguos. Guarda los ocho códigos nuevos antes de pulsar **Ya guardé los códigos**. Solo se muestran una vez. Si también perdiste los códigos y no tienes acceso al autenticador, solicita el restablecimiento de la cuenta al responsable de accesos.
- **Campana.** Muestra los tres avisos visibles más recientes. La cifra cuenta todos los pendientes. **Ver más** lleva a la [bandeja](http://localhost:8080/bandeja).

### Abrir un aviso

En la campana, la bandeja y el resumen, la flecha indica que puedes abrir el registro. El texto junto a la flecha indica adónde irás. Abrirlo marca el aviso como leído. Si prefieres quedarte en la página, usa **Marcar leído**. Los avisos informativos explican su estado y se muestran sin flecha.

Por ejemplo, al abrir una aprobación pendiente de publicación, quien gestiona el documento verá la versión exacta con **Publicar versión** antes de la vista previa. Para publicarla debe pulsar ese botón. Al abrir un aviso de lectura, el lector verá la versión que puede consultar. La confirmación de lectura del documento se hace por separado. Una convocatoria de capacitación abre el curso asignado.

## Trabajos, alertas y acceso

Las consultas en línea y las descargas denegadas por permisos cuentan para el mismo umbral. En la bitácora se distinguen por los eventos `version.preview.denied` y `version.download.denied`. Las consultas autorizadas generan `version.preview`. La confirmación de lectura genera `document.read`.

- Horizon procesa las colas. Solo un técnico activo con autenticación multifactor y sesión vigente puede abrir su panel. Revisar trabajos fallidos, espera de la cola, memoria, reinicios y antigüedad de la salida pendiente. Consultar `docker compose logs --since 15m horizon scheduler` desde una terminal autorizada. Mantener el contenido de los registros fuera de los informes compartidos.
- Redis de colas usa AOF, almacenamiento persistente y `noeviction`. Redis de caché es independiente y permite expulsión. Verificar tanto el espacio para AOF como el consumo de memoria. Un Redis sin capacidad puede rechazar escrituras.
- Al confirmar una operación se conserva el evento en `notice_outbox`. El consumidor usa bloqueo y clave de evento por destinatario. Hay cuatro intentos con pausas de 10, 60 y 180 segundos. Cada cinco minutos `tayka:avisos` reencola pendientes de al menos cinco minutos. Ante un fallo, corregir la dependencia y ejecutar `docker compose exec web php artisan tayka:avisos`. Verificar la bandeja y la bitácora, sin volver a aprobar el acto original. Un destinatario ya sin permiso no recibe los datos.
- La planificación se expresa en UTC. Todos los trabajos programados usan exclusión entre servidores y bloqueo de solapamiento. El control periódico de privilegios aplica en cada solicitud incluso si se detiene el programador. Confirmar `schedule:list` y revisar la ejecución efectiva en los logs después de reinicios.
- La política local de [alertas](../config/security.php) usa ventanas UTC de 15 minutos, cinco eventos de denegación o un cambio de privilegio. Las variables son `SECURITY_ALERTS_ENABLED`, `SECURITY_ALERTS_WINDOW_MINUTES`, `SECURITY_DENIAL_THRESHOLD` y `SECURITY_PRIVILEGE_THRESHOLD`. Se revisan la ventana actual y la anterior cada minuto. Para interrupciones mayores hay que revisar también los intervalos omitidos en la bitácora. El destino es la bandeja de oficiales activos. Estos valores iniciales siguen sujetos a aprobación operativa.

### Activación controlada de los permisos

Ensaya primero en una copia aislada con el esquema actualizado. Mantén la instalación sin tráfico, con las escrituras y los procesos de cola detenidos, hasta conciliar los resultados y comprobar la restauración. Ejecuta el control después de las migraciones y antes de habilitar los módulos y sus plantillas. Define `INFORME_RBAC` en la terminal del equipo anfitrión con la ruta de un archivo nuevo en un directorio privado, fuera de la aplicación y del repositorio. El comando evita sobrescribir un informe existente.

```sh
(
    umask 077
    set -C
    docker compose run --rm --no-deps -T web php artisan tayka:verificar-rbac --lote=100 > "${INFORME_RBAC:?Define un archivo privado para el informe}"
)
```

El verificador lee las concesiones por identificador en páginas de 1 a 500 filas. Compara las 43 combinaciones históricas de recurso y acción con la consulta de permisos vigentes. Comprueba las referencias de concesiones futuras y las designaciones P06. Los perfiles P02 a P05 se contrastan con las operaciones del catálogo. El informe contiene identificadores técnicos, operación, ámbito de grupo, empresa o registro, canal, totales, consultas y duración. El control no escribe concesiones. Un resultado distinto de cero detiene el despliegue completo, incluidas las plantillas dependientes.

- **Pérdida, ampliación o referencia ambigua**. Comprueba el objeto y la empresa. Si falta el tipo de inventario, el OSI debe revisar y volver a solicitar la lectura con el tipo correcto. Conciliar también los permisos directos de Spatie sin procedencia.
- **Trámite anterior**. El OSI revisa las solicitudes pendientes del circuito previo, incluidas las iniciadas por técnicos, cierra las anteriores y presenta las que correspondan con la operación y el alcance correctos. Conservar el historial.
- **Auditoría**. Resolver los permisos incompatibles y los encargos de escritura antes de designar al auditor. No deducir la designación del nombre de un cargo.
- **Diferencias previstas**. Documentar la aceptación de la gestión exclusiva del OSI, la restricción del arranque al primer OSI, el retiro de acceso general del comité a campañas y la lectura exclusiva del auditor. El técnico mantiene las tareas de soporte autorizadas.

Repetir la comprobación tras resolver las incidencias. Con resultado cero, validar también las pruebas por canal, los alcances de suplencias y cargos y los recorridos de OSI y auditor antes de restaurar el tráfico. Si se emitieron nuevas concesiones, conservar las revocaciones y el historial al revertir.

### Relevo y baja del oficial de seguridad

1. En **Accesos**, el OSI solicita P01 para la cuenta interna que lo reemplazará y confirma el alcance de grupo. El comité debe resolver la solicitud sin el voto de quien recibe el rol.
2. Verificar que el nuevo OSI pueda iniciar sesión, completar su segundo factor y entrar en **Accesos**. El sistema impide retirar P01 al último OSI habilitado.
3. Si hay una baja laboral, otro OSI debe registrarla en **Organización** con su motivo. La baja cierra sesiones y retira los accesos de la cuenta saliente. Verificar la bitácora y reasignar los cargos y tareas pendientes. El propio titular y el personal técnico carecen de autorización para tramitar esa baja de OSI.
4. Si se pierde el segundo factor, usar un código de recuperación de la misma cuenta. Mientras exista un OSI habilitado, el arranque y la creación de un oficial por consola quedan bloqueados. Si no hay ninguno habilitado, registrar la incidencia y seguir la recuperación de arranque que figura a continuación. Si la instalación carece de cuenta de arranque original, el operador autorizado puede usar `docker compose exec web php artisan tayka:crear-oficial correo-nuevo@example.test` con un correo disponible. Registrar el segundo factor al entrar y comprobar el evento `officer.created`.

### Recuperación excepcional de arranque

Solo el operador autorizado puede recuperar la cuenta original desactivada o vencida. Utilizar la misma dirección y registrar el motivo real. El comando solicita una contraseña oculta. El plazo permitido está entre uno y sesenta minutos. La recuperación invalida sesiones y factores anteriores. Configurar TOTP y finalizar el arranque en cuanto se resuelva la incidencia.

```sh
docker compose exec web php artisan tayka:bootstrap correo-original@example.org --recover --minutes=10 --reason="Referencia de la incidencia autorizada"
```

Si la instalación sigue inconclusa y se perdieron los factores de la cuenta inicial aún activa, agregar `--restart-setup` al mismo comando de recuperación. El operador debe verificar la identidad y registrar la incidencia. La opción no extiende una recuperación temporal vigente. No se admite la contraseña anterior. Tras vencer el plazo se usa `--recover` sin `--restart-setup`.

## Ensayo de respaldo y restauración

Ejecuta `sh bin/verify-recovery` después de construir las imágenes de `web`, `postgres` y `queue`. El [script](../bin/verify-recovery) crea un proyecto efímero y una red interna independientes. La [prueba](../tests/RecoveryFixture.php) exige el entorno de pruebas, sus hosts y sus bases específicas. No utiliza el bucket ni la base de la instalación.

1. Crea una identidad y un documento con dos versiones distintas. Cifra y confirma ambos archivos. Genera un aviso y comprueba que al vaciar la caché de prueba se conservan los permisos y el trabajo.
2. Sin escritores activos, captura la base mediante `pg_dump -Fc` y el árbol de objetos en un TAR. Reinicia la cola, procesa el aviso y verifica los originales.
3. Restaura con `pg_restore --exit-on-error` en otra base y extrae los objetos en otro directorio. Simula que se perdió el trabajo de Redis. Recupera el aviso desde la salida transaccional, comprueba el destinatario y verifica que se registra una sola entrega.
4. Comprueba el descifrado, la huella y el contenido de cada versión, la relación con el documento, las autorizaciones y la bitácora. Al salir elimina únicamente el proyecto y los archivos temporales del ensayo.

**Resultado local**. Se restauraron ambas versiones, con conciliación sin incidencias y una sola entrega. También pasó la prueba de fallo de escritura del aviso seguida de reintento en [OperationsTest](../tests/Feature/Support/OperationsTest.php). En la nube será necesario coordinar una instantánea consistente con las versiones de objetos, custodiar copias cifradas y medir pérdida y duración de recuperación frente a los objetivos aprobados.

## Procedencia de la entrega

`sh bin/test-source` prueba el verificador de fuentes con un TAR de Git y una copia alterada. Para una comprobación independiente, usar `sh bin/verify-source SHA_COMPLETO archivo.tar` desde el repositorio confiable. El identificador debe proceder de la revisión aprobada, por un canal independiente del archivo. Un error impide continuar. El paso de CI compara el checkout con el evento de GitHub. El TAR contiene las fuentes versionadas según los atributos de exportación. El binario final, las imágenes y las dependencias requieren su propia verificación y firma cuando se acuerde el despliegue.

## Imágenes

La [revisión de seguridad](auditoria/seguridad.md#actualización-del-21-de-diciembre-de-2026) contiene las imágenes verificadas. El [inventario de hallazgos](auditoria/imagenes.csv) y la tabla de abajo son históricos.

Para actualizar solo las herramientas, ejecutar `just tools`. El [instalador](../bin/install-frontend) utiliza [Bun con el bloqueo congelado](https://bun.com/docs/pm/cli/install) y omite los scripts de instalación de terceros. Conservar `package-lock.json` como único bloqueo de JavaScript y actualizarlo junto con `package.json` al cambiar dependencias. Node ejecuta los comandos del proyecto mediante `node --run`. Al actualizar Playwright, mantener la misma versión en [la imagen de navegador](../docker/browser.Dockerfile) y en el bloqueo.

Ejecutar `just scan-images` tras construir web, postgres, queue, node y browser. El escáner actualiza su catálogo y comprueba cada imagen sin red ni acceso al socket de Docker. En `.codex/trivy/scan.*` se conservan la identidad, la plataforma y el informe JSON por servicio. Los resultados son locales. Un error operativo, una evidencia ausente o un aviso alto o crítico interrumpen la entrega. Repetir el análisis en la arquitectura del despliegue y revisar la [matriz de seguridad](../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md).

### Primer registro del 20 de diciembre de 2026

Trivy 0.69.3, base actualizada a las 07:12 UTC. El [inventario](imagenes.csv) conserva el identificador de imagen, paquete y versión por alerta. El recuento considera identificadores CVE distintos por imagen. Un mismo CVE puede aparecer en más de una fila o servicio.

| Imagen local y uso | Críticas | Altas | Tratamiento propuesto |
| --- | ---: | ---: | --- |
| PHP 8.4.29, web, Horizon y Scheduler | 0 | 2 | Actualizar BusyBox y SQLite cuando los paquetes corregidos estén disponibles en el repositorio de la base. Repetir las pruebas y el escaneo. |
| PostgreSQL 17.12 | 0 | 1 | Revisar BusyBox con el mismo criterio. Se inicia con el usuario postgres sin el programa auxiliar gosu. |
| Redis 7.4.12, caché y colas | 0 | 0 | Mantener la separación y revisar de nuevo en cada reconstrucción. |
| Node 24, compilación | 0 | 37 | Actualizar la imagen de herramientas y comprobar los avisos del paquete tar y las bibliotecas de sistema. |
| Playwright 1.66.1, pruebas | 0 | 23 | Revisar los avisos de tar y GStreamer. Conservar el aislamiento de navegador y limitar el contenido ejecutado a las pruebas del repositorio. |

El primer análisis encontró alertas críticas en las imágenes de PHP, PostgreSQL y Node. Se cambiaron las bases, se actualizaron paquetes y se retiraron herramientas de compilación de la imagen PHP. La tabla recoge los resultados de las imágenes reconstruidas. Trivy avisó de información incompleta sobre el ciclo de soporte de Alpine y de una referencia sin detalles. El alcance se limita a componentes detectables por el escáner. Los avisos altos quedan abiertos para evaluación de aplicabilidad y corrección por Desarrollo y Operación antes de producción. No hay una excepción de riesgo aprobada.
