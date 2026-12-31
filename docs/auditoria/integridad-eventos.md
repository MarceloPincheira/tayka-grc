# Investigar cambios y preservar el historial

Esta guía está dirigida al OSI y a quien opera la base de datos. Para la navegación paso a paso consulta [Gobierno y bitácora](../manual/09-gobierno.md). Los controles y sus límites están en la [revisión de seguridad](seguridad.md).

## Del aviso a los hechos

1. En **Gobierno → Bitácora → Eventos del sistema** filtra por señal, resultado o ID de cuenta. La cuenta P01 puede abrir las diferencias. Un permiso corporativo de consulta delega únicamente los metadatos. El perfil P06 revisa los expedientes que tiene asignados.
2. Anota los identificadores del evento, la cuenta y el objeto, la fecha con zona y la correlación. El nombre mostrado proviene del directorio actual. El ID registrado sobrevive al cambio de nombre. El rol de base es el usuario de conexión.
3. Abre **Seguir correlación**. Revisa los cambios confirmados, la operación funcional registrada en `audit_events` y la respuesta del servidor. **Ver historial del objeto** sirve para detectar correcciones posteriores. El orden de referencia es el identificador del evento. Las consultas dejan su propio rastro y cada página conserva el corte inicial.
4. Contrasta el cambio con las autorizaciones vigentes en ese momento, la aprobación, el alcance, el registro de acceso y las ventanas de mantenimiento. Conserva la evidencia antes de corregir. Una señal puede corresponder a una actuación legítima.

### Ejercicio con una acción sintética

Una cuenta P05 autorizada actualiza el avance de 17 % a 63 %. El formulario también propone otra identidad y una correlación ajena. El OSI puede recuperar los siguientes registros con la misma correlación generada por el servidor.

| Registro | Interpretación |
| --- | --- |
| `data.update` sobre `actions` | `progress` pasó de 17 a 63. La cuenta es la de la sesión que ejecutó la operación. |
| `data.insert` sobre `audit_events` | El evento funcional fue `accion.avance`. |
| `request.identity_ignored` | Se descartó la identidad aportada en `actor_id`. El valor recibido queda fuera del historial técnico. |
| `request.completed` | La petición POST de avance terminó correctamente con redirección. La señal anterior se refiere a la identidad propuesta. |

La prueba de [navegador](../../tests/browser/ciclo-eventos.spec.ts) comprueba también el acceso denegado de otras ocho cuentas y la proyección sin diferencias de un lector delegado. El resultado HTTP puede corresponder a una redirección. Para confirmar una escritura revisa la entrada de datos y la bitácora funcional.

### Cómo interpretar las señales

| Señal | Revisión sugerida |
| --- | --- |
| Cambio sin atribución | Contrasta hora y rol con comandos, cargas y mantenimiento. Una escritura SQL sin contexto queda sin cuenta de aplicación. |
| Cambio de privilegios | Revisa la versión del perfil, permisos, vigencia, solicitante y aprobación. Incluye altas autorizadas. |
| Alteración de la bitácora o vaciado | Preserva una copia y contrasta el comprobante. Los vaciados identifican la tabla y la operación. Para recuperar filas se necesita el respaldo. |
| Identidad enviada por el cliente | Examina la cuenta real y el resultado de la petición de escritura. Un cliente defectuoso también puede enviar el campo reservado. |
| Acceso denegado, autenticación fallida o solicitud fallida | Compara el resultado con la sesión, la ruta y el permiso. Los intentos sin identidad verificada permanecen sin autor. |
| Tarea fallida | Contrasta el identificador de cola, cuando esté disponible, y el nombre técnico de la tarea con los registros del trabajador. |

El registro técnico distingue la web y sus API, las colas, las tareas programadas instrumentadas y las escrituras sin contexto. El contexto de cola tiene correlación propia. Se conserva la plantilla de ruta, sin incluir parámetros concretos, cuerpos, credenciales ni contenido de archivos. Se muestran campos seleccionados como avance, estados, fechas e identificadores. **Valor reservado** indica que hubo una diferencia cuyo contenido se omite. Un cambio revertido deja de existir como mutación confirmada.

## Despliegue

1. Respalda la instalación y detén escritores, trabajadores y tráfico antes de migrar. La migración instala los [disparadores](../../database/sql/system-events.sql) sobre las tablas actuales del esquema público. La cobertura comienza con su instalación. La migración se niega a revertir una tabla de eventos que ya contiene evidencia.
2. Separa el propietario de la base, la conexión de la aplicación y la custodia de comprobantes. Con un rol de aplicación distinto del propietario, otórgale lectura de `public.system_events` y ejecución de `public.tayka_append_event(text,text,text,text,text,jsonb)`. Evita que sea dueño de las tablas o que pueda cambiar disparadores, escribir en el historial directamente o asumir privilegios de administrador. Mantén la afinidad de sesión de PostgreSQL durante cada solicitud o trabajo. El contexto usa variables de conexión.
3. Configura una clave aleatoria exclusiva en `SYSTEM_EVENTS_SEAL_KEY` mediante el gestor de secretos del verificador. A falta de una clave independiente se usa `APP_KEY`, lo que comparte confianza con la aplicación. Conserva las claves necesarias para verificar comprobantes previos a una rotación. Comprueba que las instancias de sellado y verificación usan la misma clave.
4. Verifica la cobertura, conserva el primer comprobante y reactiva los procesos con la versión migrada. Cada tabla de negocio nueva requiere ambos disparadores en su migración. La [lista de exclusiones](../../app/Support/Services/SystemEventCoverage.php) se limita al propio historial y a infraestructura de Laravel, como caché, sesiones, colas, migraciones y recuperación de contraseña.

## Comprobaciones periódicas y restauración

Ejecuta los comandos desde la raíz del proyecto. Los ejemplos utilizan un directorio de custodia ya montado en el contenedor y restringido al operador. Los nombres de archivo deben ser nuevos al sellar. Custodia el resultado en otro dominio administrativo con control de versiones y protección contra sustitución.

```sh
docker compose exec -T web php artisan tayka:verificar-eventos
docker compose exec -T web php artisan tayka:verificar-eventos --sellar=/custodia/corte-001.json
docker compose exec -T web php artisan tayka:verificar-eventos --comprobar=/custodia/corte-001.json
docker compose exec -T web php artisan tayka:verificar-eventos --comprobar=/custodia/corte-001.json --sellar=/custodia/corte-002.json
```

El [verificador](../../app/Support/Services/VerifySystemEvents.php) comprueba la presencia y activación de los disparadores previstos, recalcula las huellas SHA-256 y sus enlaces y verifica el comprobante HMAC cuando se indica. Los saltos de numeración son posibles tras reversiones. Una comprobación correcta devuelve 0. Ante error preserva la base, los registros externos y los comprobantes existentes, detén la promoción de la copia y escala el incidente. Evita emitir un nuevo corte como sustituto de la investigación.

Antes de restaurar, selecciona el comprobante correspondiente al respaldo. Usa una red aislada y compruébalo antes de iniciar escritores. Si el corte confiable más reciente es posterior a la copia, justifica el intervalo faltante o recupera los eventos de ese intervalo. El [ensayo de restauración](../../bin/verify-recovery) contrasta un comprobante generado antes del volcado con otra base restaurada. El [ensayo de carga](../../tests/LoadFixture.php) verifica la cadena tras escrituras concurrentes.

## Integridad y límites de atribución

- Una cadena coherente por sí sola no detecta que se haya retirado su tramo final. El último comprobante auténtico custodiado externamente permite detectar pérdidas que alcancen ese corte. Los sucesos posteriores siguen expuestos hasta su próximo sellado. Un comprobante de una base vacía no acredita eventos posteriores.
- El registro identifica una cuenta autenticada o un origen técnico. Una sesión compartida o comprometida requiere evidencia adicional para identificar a la persona. El comprobante autentica un corte del sistema mediante una clave compartida. La aplicación no firma cada actuación con una clave individual.
- Un administrador de infraestructura podría alterar funciones, desactivar y reactivar disparadores, declarar otro contexto o reconstruir evidencia local. El verificador revisa cobertura actual y consistencia del historial. Para detectar lagunas de ese tipo hacen falta supervisión externa del esquema y de las conexiones, copias protegidas y contraste con fuentes independientes. Los intentos SQL rechazados y las caídas previas a Laravel requieren registros de infraestructura.
- La captura de modificaciones comparte transacción con la escritura y falla de forma cerrada. El resultado de la petición se registra al terminar. Una interrupción tras confirmar los datos podría dejar la mutación sin el evento HTTP final. Investiga correlaciones incompletas y conserva la telemetría del servidor.
- Deben acordarse custodia, intervalo de sellado, retención, revisión de señales y alertas externas. El sellado es manual o a cargo del operador. Mide el crecimiento, el coste de la verificación completa y la contención de escritura bajo carga real. Si se exige prueba individual de autoría, evalúa firma personal, tiempo confiable y custodia independiente.
