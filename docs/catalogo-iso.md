# Catálogo ISO del SGSI

## Qué se instaló

El catálogo local se obtuvo de los dos PDF autorizados por el propietario. En esta instalación hay 123 fichas.

| Fuente y páginas físicas en el PDF | Fichas | Uso |
| --- | ---: | --- |
| NCh-ISO/IEC 27001:2023, páginas 8 a 18 | 30 | Requisitos de los capítulos 4 a 10 del SGSI, organizados según la estructura del Anexo SL |
| NCh-ISO/IEC 27001:2023, páginas 19 a 28 | 93 | Controles del Anexo A, distribuidos en las familias 5, 6, 7 y 8 con 37, 8, 14 y 34 controles |
| NCh-ISO/IEC 27002:2022, páginas 21 a 174 | 93 vínculos | Propósito, guía y datos adicionales de cada control del Anexo A |

El Anexo SL de las directivas ISO no figura como documento independiente en las fuentes recibidas. Las cláusulas terminales de 27001 son las unidades de consulta. Los encabezados intermedios 6.1, 7.5, 9.2 y 9.3 se incluyen en el título de sus apartados. Las letras y los numerales internos se conservan en el texto de cada cláusula.

El vínculo con 27002 se establece por código. Por ejemplo, A.5.1 corresponde a 5.1. Se conservan los títulos de ambas ediciones incluso cuando difieren. Las páginas se cuentan desde la primera hoja de cada archivo. La extracción normaliza ligaduras, espacios y saltos de línea. La tabla de la primera guía se presenta por filas con sus etiquetas. Se conservaron 18 notas de traducción y 15 apartados sin información adicional se muestran sin ese bloque.

## Consultar y aplicar

1. Con el rol de oficial o el permiso corporativo de gestión de controles, abre [Controles → Catálogo ISO](http://localhost:8080/controles?catalog=iso). Se puede consultar antes de crear una empresa.
2. Elige **Requisitos del SGSI** o **Controles del Anexo A**. Filtra por capítulo o familia y busca por código o nombre. Para distinguir el requisito 5.1 del control A.5.1 usa el prefijo A. En la vista exclusiva del Anexo A también puedes buscar el número de la guía, por ejemplo 5.1.
3. Abre una ficha para consultar su texto y las páginas de origen. En el Anexo A verás además el propósito y la guía. Para comenzar una evaluación, registra la empresa en Organización y crea el alcance en **Marcos y alcances**. Desde la ficha elige **Registrar aplicabilidad** y completa la decisión. La edición queda seleccionada.
4. En **Cobertura**, abre la celda correspondiente al servicio para consultar la referencia junto a la medida, el responsable y los documentos autorizados. **Volver a la evaluación** devuelve el foco al botón de consulta. La guía es una referencia de la edición, por lo que no suma un segundo control al cálculo.

La consulta global se reserva al gestor. Para las demás personas, el servidor comprueba que la edición esté en una decisión del control y empresa autorizados y que exista en el período consultado. La fecha histórica no restablece un permiso vencido. Los listados incluyen datos de identificación y el propósito breve. El texto completo se solicita al abrir una ficha, se entrega como texto sin HTML y la respuesta se marca como privada y sin almacenamiento. Los eventos de consulta registran usuario, edición y resultado sin copiar el texto.

## Instalación local reproducible

Usa los originales autorizados fuera del repositorio. Se necesita el servicio `web` en ejecución, Python 3.10 o posterior con un entorno virtual y Bash. Desde la raíz del proyecto, sustituye las dos rutas por las de esos originales.

```sh
python3 -m venv "$HOME/.venvs/tayka-iso"
export PYTHON="$HOME/.venvs/tayka-iso/bin/python"
"$PYTHON" -m pip install -r bin/iso/requirements.txt
docker compose exec -T web php artisan migrate --path=database/migrations/2026_01_02_030002_iso_references.php
bin/import-iso --check "/ruta/27001.pdf" "/ruta/27002.pdf"
bin/import-iso --apply "/ruta/27001.pdf" "/ruta/27002.pdf"
bin/import-iso --check "/ruta/27001.pdf" "/ruta/27002.pdf"
```

[El importador local](../bin/import-iso) comprueba las dos huellas de origen antes de procesar los PDF. La tubería envía el lote por la entrada estándar a `tayka:iso-import` sin generar archivos intermedios. El comando de Laravel admite hasta 8 MiB de JSON UTF-8 y comprueba la estructura, los códigos, las páginas y la huella canónica completa. El contenido forma parte de la base y de sus respaldos. Limita esos accesos y evita subir originales, texto, volcados o capturas de datos reales a Git, CI y servicios externos.

- `--check` calcula las altas sin escribir. Ante diferencias de nombre, marco o contenido se debe revisar la procedencia del registro en conflicto. Se conservan las evaluaciones existentes.
- `--apply` vuelve a comprobar el lote dentro del proceso de carga. Serializa escrituras de catálogo y registra las altas en una transacción junto con el evento `iso.imported`. Una repetición idéntica conserva todas las identidades y deja la bitácora sin cambios.
- Otra edición o una copia con distinta huella requiere cotejar el nuevo origen y revisar el extractor y el manifiesto. No se debe sustituir una edición ya evaluada. Para revertir una versión de la aplicación conserva las tablas y las referencias usadas por el historial.

## Verificación de la carga

Se cotejaron los códigos, títulos, textos, secciones y páginas con una lectura independiente de los PDF. La instalación local partió con el catálogo vacío. La primera carga agregó 123 registros en cada una de las tablas `controls`, `control_editions` e `iso_references`. Se compararon todos los campos y las huellas de cada fila con el lote. La repetición produjo cero altas, conservó los identificadores y dejó un único evento de importación. No se crearon alcances, decisiones ni evaluaciones.

La huella SHA-256 del lote canónico de esta instalación es `bf9b20fee35c6c3e5d4fb8fc6d7cf1a7228a9aac05ea5c5702b85a49a91d602a`. Las de los PDF están en [IsoCatalog](../app/Compliance/IsoCatalog.php). Las [pruebas del comando](../tests/Feature/Compliance/IsoImportTest.php) usan registros inventados para cubrir alteraciones, fallos transaccionales, conflictos, ediciones anteriores y repetición.
