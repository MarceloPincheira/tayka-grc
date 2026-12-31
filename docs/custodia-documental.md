# Custodia de documentos del SGSI

**Antes de empezar a trabajar con datos oficiales**, compara cada archivo con la copia aprobada, guarda una referencia firmada fuera del equipo y ensaya una restauración. Una coincidencia tras la migración indica que recuperaste el mismo conjunto verificado en el origen. Para acreditar que ese conjunto era el correcto, conserva también la aprobación y los originales de procedencia conocida.

```mermaid
flowchart TD
    accTitle: Cómo comprobar una restauración
    accDescr: El mismo corte produce el respaldo y el manifiesto. Firma el manifiesto fuera del equipo y restaura la copia en un destino aislado. Si falla la firma o el cotejo, mantén el destino cerrado.
    A["Corte sin escrituras"] --> B["Crear el<br/>respaldo"]
    A --> C["Firmar el<br/>manifiesto"]
    B --> D["Restaurar<br/>sin tráfico"]
    C --> E["Verificar<br/>la firma"]
    D --> F{"¿Firma y cotejo<br/>correctos?"}
    E --> F
    F -->|Sí| G["Revisar<br/>muestras"]
    F -->|No| H["No abrir<br/>el destino"]
```

## 1. Identificar el original aprobado

1. Pide al responsable del SGSI el inventario aprobado y los archivos originales por un canal de confianza. Registra en un lugar protegido el código, la versión, la aprobación y la huella de cada archivo. En macOS puedes calcularla con `shasum -a 256 "archivo.pdf"`.
2. Tras la carga, comprueba la ficha y el número de versión en la biblioteca. Descarga el **original** y calcula de nuevo su SHA-256. Debe coincidir con la huella de origen. Si convertiste un Word a Markdown, conserva el Word original y registra la conversión y su revisión como una nueva versión.
3. Para cotejar un PDF o Word exportado desde Tayka GRC, usa la huella de la **emisión** del mismo formato y versión. Un PDF exportado y el Markdown que le dio origen tienen huellas distintas. Si necesitas conservar una emisión concreta, genérala y revísala antes del corte.

## 2. Guardar un manifiesto y un respaldo del mismo instante

El manifiesto es un inventario en texto que permite volver a comprobar los archivos. Restringe su acceso a operadores autorizados. Contiene identificadores y huellas de **todas las empresas**, incluidas las evidencias, los borradores y las versiones históricas. Aunque omite nombres, contenidos, rutas y claves, estos datos pueden permitir correlacionar documentos conocidos.

Durante una ventana de mantenimiento, detén las cargas, descargas con emisión, revisiones y demás escrituras. Espera a que terminen las tareas en curso y pausa los trabajadores y el programador. Mantén el servicio `web` disponible para consola. PostgreSQL proporciona una vista consistente de las filas, pero el almacenamiento de originales es independiente.

Desde la raíz del proyecto, ejecuta en una terminal autorizada los siguientes pasos. El ejemplo crea un directorio privado nuevo fuera del repositorio. Usa un volumen cifrado.

```sh
set -e
umask 077
directorio=$(mktemp -d "$HOME/custodia.XXXXXXXX")
corte="$directorio/corte.ndjson"
docker compose exec -T web php artisan documentos:manifiesto > "$corte"
docker compose exec -T web php artisan documentos:manifiesto --verificar < "$corte"
tail -n 1 "$corte"
printf 'Directorio del corte %s\n' "$directorio"
```

Continúa únicamente si las dos órdenes terminan con código 0, aparece «Coinciden» y los totales son los esperados. Una instalación vacía también puede producir un manifiesto válido. La primera línea identifica el esquema. Las siguientes contienen identificadores, número y estado almacenado de versión, o identificadores y formato de emisión, tamaño en bytes, SHA-256 y una huella de metadatos. La última indica cuántas versiones y emisiones se comprobaron. Conserva el archivo exacto, incluido su salto de línea final.

Sin reabrir las escrituras, respalda juntos PostgreSQL completo, que incluye las emisiones cifradas, y el [disco privado](../config/filesystems.php), en `storage/app/private` o el prefijo `tayka` del almacenamiento de objetos. Custodia aparte la `APP_KEY` y las claves anteriores que aún permitan descifrar archivos. Conserva también la versión del código y la configuración necesaria para restaurar. Protege los respaldos con cifrado y guarda al menos una copia desconectada del equipo. Sigue el [ensayo de restauración de Tayka GRC](operacion.md#ensayo-de-respaldo-y-restauración) y las [recomendaciones de CISA para copias desconectadas](https://www.cisa.gov/sites/default/files/2023-01/CISA_MS-ISAC_Ransomware%20Guide_S508C.pdf#page=3).

## 3. Firmar fuera del equipo

Entrega al custodio el manifiesto por un canal protegido. Debe contrastar el inventario con el registro del paso 1 y verificar qué versión corresponde a cada ficha. Si quien controla la base puede reemplazar también la referencia y las claves de confianza, la comparación pierde su valor.

Una opción con [OpenSSH](https://man.openbsd.org/ssh-keygen) es crear una clave exclusiva en **otro equipo de confianza**. El custodio hace esto una sola vez, introduce una frase de paso y protege la clave privada. La clave privada nunca se copia a Tayka GRC.

```sh
umask 077
clave="$HOME/.ssh/firma-sgsi"
ssh-keygen -t ed25519 -f "$clave" -C custodia-sgsi
ssh-keygen -lf "$clave.pub"
```

Quien verifica recibe **solo la clave pública** y confirma su huella por un segundo canal. Con esa clave ya autenticada, prepara una vez el archivo de firmantes en un lugar protegido. En este ejemplo la clave pública se llama `firma-sgsi.pub`.

```sh
ssh-keygen -lf firma-sgsi.pub
awk '{print "custodia", $1, $2}' firma-sgsi.pub > "$HOME/firmantes-sgsi"
```

Por cada corte, el custodio firma la copia revisada desde la carpeta que contiene el manifiesto.

```sh
ssh-keygen -Y sign -f "$HOME/.ssh/firma-sgsi" -n tayka-grc-documentos corte.ndjson
```

Guarda `corte.ndjson` y `corte.ndjson.sig` con retención protegida y administración independiente. Registra fecha, entorno, responsable, referencia del respaldo, versión del código, totales y motivo del corte. Identifica por separado cuál es el último corte aprobado para detectar un intento de sustituirlo por otro anterior que conserve una firma válida. La firma acredita el uso de la clave sobre esos bytes. Por sí sola no certifica la fecha, el autor del documento ni la validez jurídica de la aprobación.

## 4. Verificar antes de abrir el destino

Restaura el respaldo sin tráfico ni trabajadores, con el mismo código confiable y las claves necesarias. Confirma que la base y el disco de destino están aislados del origen. Recupera la referencia aprobada y su firma. Usa el archivo de firmantes que autenticaste previamente. Rechaza cualquier sustitución del archivo de firmantes incluida con el respaldo.

Desde un entorno confiable con acceso a la consola del **destino**, apunta `corte` a la copia recibida y ejecuta desde la raíz del proyecto de destino.

```sh
set -e
corte="$HOME/custodia-recibida/corte.ndjson"
ssh-keygen -Y verify -f "$HOME/firmantes-sgsi" -I custodia \
  -n tayka-grc-documentos -s "$corte.sig" < "$corte"
docker compose exec -T web php artisan documentos:manifiesto --verificar < "$corte"
```

Exige código 0 en ambos pasos. Abre una muestra de originales y emisiones, comprueba accesos y bitácora, registra el resultado y habilita un único destino para las nuevas escrituras. Si se siguió trabajando en el origen después del ensayo, repite el ciclo con un corte final.

**Si algo falla**, conserva la referencia y la copia restaurada, suspende la apertura y revisa la clave, el respaldo y los identificadores afectados. Para localizar diferencias cuando el destino sí genera un inventario válido, guárdalo en otro archivo privado y compara ambos con `diff -u` en el equipo de confianza. No reemplaces la referencia para hacer pasar la verificación. Una emisión nueva o un cambio autorizado de estado también cambian el inventario. Genera otro corte después de cada publicación importante y antes de una migración, y conserva el anterior.

## Cobertura y límites

- El [comando](../app/Compliance/Console/Commands/DocumentManifestCommand.php) comprueba los bytes descifrados, tamaños y huellas de cada versión y emisión, el vínculo de cada emisión con su original, y los diseños asociados. La [huella de metadatos](../app/Compliance/Services/DocumentManifest.php) incluye título, empresa, fechas, revisión, vigencia y distribución de la versión. Bloquea el corte ante versiones pendientes o dañadas. No emite archivos nuevos ni cambia estados. La conciliación diaria `cumplimiento:conciliar` también busca objetos huérfanos y puede marcar daños y enviar avisos.
- El inventario se limita a versiones y emisiones registradas. Quedan fuera los archivos sin registro, las concesiones individuales de acceso, otras tablas, la integridad del ejecutable y los posibles cambios anteriores a la primera referencia confiable. La [verificación del código](operacion.md#procedencia-de-la-entrega) y la recuperación integral requieren comprobaciones independientes.
- Frente a [OWASP A08](https://top10.owasp.org/2025/A08_2025-Software_or_Data_Integrity_Failures/) y [MITRE ATT&CK T1565.001](https://attack.mitre.org/techniques/T1565/001/), las [pruebas de custodia](../tests/Feature/Compliance/DocumentManifestTest.php) cubren corrupción, sustitución simultánea de archivo y huella, omisiones, cambios de estado y referencias truncadas. Para [CIS Control 11](https://www.cisecurity.org/controls/data-recovery) queda por ensayar la restauración con la infraestructura elegida, definir responsables y plazos de retención y medir tiempo y pérdida admisible de datos.
