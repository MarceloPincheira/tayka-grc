# Verificación de lectura y búsqueda de evidencias

## Delimitación

La función 23 y el esquema de cumplimiento relacionan el archivo con una solicitud, versión, decisión, control, edición, alcance, empresa y período. La matriz de cobertura utiliza esos respaldos para verificar controles. Otros módulos también admiten archivos o relaciones con evidencias. Esta entrega solo procesa versiones confirmadas y sanas de solicitudes de controles aplicables del Anexo A de ISO 27001. Se usa la edición de la decisión y se comprueba el período. Un vínculo posterior desde otro módulo no habilita OCR. El nombre del archivo es el identificador de descarga de la plataforma porque la versión no conserva el nombre local.

## TDD y regresiones

- Se definieron primero los criterios en OpenSpec. Las pruebas de extracción cubren JPEG, PNG, PDF mixto, DOCX, XLSX, TXT y CSV, así como archivos inválidos y límites. Las de cola comprueban la confirmación de la transacción, idempotencia, huella, revocación, reintento, revisión y conservación de la lectura válida. Las de consultas privadas comprueban propiedad, cifrado, empresa y comparación más allá de la primera página.
- Las tres pruebas iniciales de búsqueda de evidencias fallaron sin la nueva fuente. Pasaron al integrar las citas con la búsqueda global, la lectura y el original. Se reprodujeron cuatro fallos adicionales relativos al título heredado, la diferencia entre denegación y ausencia al revisar y reprocesar y la comparación con el motor caído. Las pruebas de interfaz detectaron la etiqueta de página incorrecta para hojas de cálculo y el mensaje de indisponibilidad.
- Se reprodujo la carga de todo el texto con 35 versiones sintéticas. Se verifica ahora el procesamiento en lotes de 16 y la autorización de referencias con metadatos. La regresión de cumplimiento, espacio de trabajo, eventos, términos y extracción pasó 571 pruebas con 13 726 aserciones. Tras el ajuste de lotes se repitieron 62 pruebas específicas con 921 aserciones. Se usaron bases y discos privados aislados.
- Vitest pasó 466 pruebas. Se comprobaron tipos, formato PHP, Larastan, compilación y enlaces del manual. Vite advirtió sobre fragmentos de más de 500 kB.
- Pasaron 37 recorridos Playwright en Chromium de escritorio y móvil emulado. El flujo adjunta un PDF sintético, encuentra la segunda página por OCR, comprueba el enlace al original, guarda una consulta, revisa, reprocesa y compara. Incluye comprobaciones de desbordamiento y axe en la lectura. Se corrigieron el tipo de respuesta de Inertia y la selección de la consulta de prueba por nombre. Se verificaron 1406 eventos contra el comprobante previo de la base desechable.

## Reproducción en entorno aislado

Con dependencias, imágenes del proyecto y frontend compilado según el README, usa un proyecto de pruebas nuevo. El servidor carga datos sintéticos y usa una cola síncrona para el recorrido. Las pruebas de cola de Pest verifican también los límites entre la entrega, el despacho y la ejecución del trabajo.

```sh
prueba_busqueda() {
    docker compose -p tayka-prueba-busqueda -f compose.yaml -f docker/search-tests.yaml "$@"
}
prueba_busqueda up -d --wait semantic test-web
prueba_busqueda exec -T test-web php artisan tayka:verificar-eventos --sellar=/tmp/pre-e2e.seal
prueba_busqueda exec -T semantic python -m unittest -v test_semantic
prueba_busqueda run --rm --no-deps -T browser node --run e2e -- --workers=1 \
    tests/browser/evidencia-ocr.spec.ts \
    tests/browser/busqueda-documental.spec.ts \
    tests/browser/busqueda-inmediata.spec.ts \
    tests/browser/search.spec.ts \
    tests/browser/audit-navigation.spec.ts \
    tests/browser/ciclo-lectura-directa.spec.ts \
    tests/browser/ciclo-navegacion-global.spec.ts \
    tests/browser/controles-evidencias.spec.ts \
    tests/browser/evidence-review.spec.ts
prueba_busqueda exec -T test-web php artisan tayka:verificar-eventos --comprobar=/tmp/pre-e2e.seal
prueba_busqueda --profile tools down --volumes
```

## Seguridad y pendientes

| Ámbito | Comprobación |
| --- | --- |
| OWASP Top 10 A01, CIS Controls 6 | El permiso de archivo se comprueba antes de descifrar y puntuar y al servir lecturas, referencias y originales. Se prueba que una persona sin acceso no pueda deducir la existencia de una versión ajena al revalidar, revisar o reprocesar. |
| OWASP Top 10 A02, CIS Controls 3 | Se cifran páginas, criterios y referencias. Se contrasta la huella del archivo al extraerlo. No se incluyen originales ni fragmentos en los trabajos. |
| OWASP Top 10 A03, CIS Controls 16 | Conversores locales con argumentos fijos y límites. Lectura de valores de Excel sin ejecutar fórmulas. Pruebas de XML, entradas no válidas y renderizado literal. |
| MITRE ATT&CK T1213 y T1005, CIS Controls 8 | Restricción de alcance y versiones, denegación de consultas de otros titulares y verificación de la cadena de eventos. Se registran intentos, revisiones y fallos sin el texto del archivo. |

Estos controles se verificaron en el alcance de la funcionalidad. Quedan pendientes las mediciones con grandes volúmenes y escaneos de calidad diversa, la prueba en un teléfono físico y la activación de migraciones, cola y preparación histórica en el entorno de destino. Una capa digital parcial puede impedir el OCR de una imagen dentro de la misma página. La lectura siempre debe cotejarse con el original antes de decidir sobre el cumplimiento.
