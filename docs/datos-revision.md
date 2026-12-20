# Datos de revisión local

Inicia sesión con el oficial habitual. Busca **[Ejemplo]** o selecciona **[Ejemplo] Nexo Norte** en los filtros de empresa. La segunda sociedad, **[Ejemplo] Nexo Sur**, tiene resultados distintos para comparar.

## Recorrido sugerido

1. Abre [Resumen](http://localhost:8080/) y compara seis meses de mediciones. Desde la [Bandeja](http://localhost:8080/bandeja) puedes abrir el riesgo de privilegios excesivos y la acción de revisión de permisos.
2. En [Organización](http://localhost:8080/organizacion?tab=catalogos&catalog=functions), revisa el nombre y la descripción de «Revisar privilegios». Editar la función conserva sus asignaciones. Al registrar un titular puedes crear una función y queda seleccionada automáticamente. Consulta también la matriz RACI y las guardias.
3. En [Inventario](http://localhost:8080/inventario), busca «Directorio Norte» y sigue sus dependencias hasta el portal. Hay activos, servicios, procesos, contratos, proveedores, clientes e integraciones.
4. En [Controles](http://localhost:8080/controles), busca `NX-ACC`. Revisa la aplicabilidad, la evaluación de madurez, los requisitos legales ficticios y los respaldos. En [Evidencias](http://localhost:8080/evidencias) compara una solicitud aprobada con la prueba de restauración en revisión. Las dos series recurrentes quedan pausadas.
5. Desde [Riesgos](http://localhost:8080/riesgos), compara las evaluaciones inherentes y residuales. Sigue las [acciones](http://localhost:8080/acciones), [incidentes](http://localhost:8080/incidentes), [hallazgos de auditoría](http://localhost:8080/auditorias) y [acuerdos del comité](http://localhost:8080/comite). Los votos, firmas y enmiendas pertenecen a las identidades ficticias.
6. En [Terceros](http://localhost:8080/terceros), abre «Revisión de privilegios del portal» para descargar el ZIP con las referencias ocultas. Compara el cuestionario de seguimiento. En [Comunicaciones](http://localhost:8080/comunicaciones) selecciona Nexo Norte para ver los hilos y notas del oficial.
7. En [Excel](http://localhost:8080/intercambio), selecciona Nexo Norte y revisa el lote de dos filas. Propone pasar una acción del 65 % al 75 % y crear otra. La carga deja ambas filas sin aplicar.

## Instalación y efectos

Con las migraciones aplicadas, un único oficial habilitado y almacenamiento privado local, ejecuta el siguiente comando en el entorno de desarrollo si aún no has cargado los ejemplos.

```sh
docker compose exec web php artisan db:seed --class=ReviewSeeder --no-interaction
```

La carga es explícita y se ejecuta una sola vez. Se puede repetir el comando para confirmar su estado. El bloqueo de PostgreSQL y el evento `review.seeded` de [Bitácora](http://localhost:8080/bitacora) evitan duplicados aunque edites los ejemplos. Ante un error, la transacción se revierte y se retiran los archivos nuevos. Se conservan los registros existentes y el catálogo ISO.

- **Totales y alcance.** Los ejemplos se suman a los indicadores globales. Si el grupo aún no tiene declaración del SGSI, queda registrada una primera versión de ejemplo solo para las dos sociedades ficticias. Aparece en el historial y se puede crear una nueva versión con la composición que corresponda. Si ya existe una declaración se conserva y los ejemplos usan alcances operativos independientes. La carga no registra solicitudes ni certificados.
- **Identidad.** Se conservan las credenciales y permisos del oficial actual. Las tres cuentas de ejemplo tienen contraseñas aleatorias descartadas, sin roles. El titular ficticio del OSI puede consultar los tres cuestionarios de ejemplo y responder los dos abiertos durante 90 días. El lote de Excel y dos avisos internos quedan asociados al oficial existente.
- **Operación.** La carga no envía mensajes externos, habilita Slack ni aplica importaciones. Los vencimientos se calculan desde el día de la carga. Mientras mantengas los registros, los procesos ordinarios pueden generar avisos internos al vencer los respaldos. Los permisos externos, las suplencias, la configuración global del comité, las sesiones y los secretos quedan fuera de la carga.

Las pruebas [de integridad y repetición](../tests/Feature/ReviewSeederTest.php) y [de descargas y Excel](../tests/Feature/ReviewDownloadsTest.php) usan una base independiente y almacenamiento privado de prueba.
