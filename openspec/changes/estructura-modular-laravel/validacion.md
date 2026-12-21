# Validación de la organización modular

## Compatibilidad

Se tomó como referencia la revisión `96457da` de la rama local de desarrollo. Para comparar los registros HTTP se sustituyó en la lista anterior el nombre completo de cada clase por su nueva ubicación. Las 185 rutas conservaron métodos, dominio, URL, nombre, acción y cadena de middleware. El conjunto de 181 comandos de Artisan coincidió.

| Riesgo al cambiar la estructura | Evidencia |
| --- | --- |
| Dos clases del mismo nombre se confunden entre módulos | La [prueba de estructura](../../../tests/Unit/ModuleStructureTest.php) falló inicialmente en los siete módulos. Tras el traslado se verificaron los 199 destinos de PHP y Composer regeneró el mapa optimizado con comprobación PSR-4 estricta. |
| Un usuario pierde permisos o un aviso se entrega dos veces | La [prueba de persistencia](../../../tests/Feature/Support/PersistentIdentitiesTest.php) carga el tipo original de usuario y ejecuta dos veces el mensaje serializado anterior. Cubre la entrega autorizada y la revocación antes del envío. |
| Una vista auxiliar se trata como página | El [inventario de Inertia](../../../tests/frontend/inertia-pages.test.ts) encontró inicialmente 98 archivos Vue en los directorios de páginas. Quedaron 22 entradas y 76 componentes internos. |
| Las guías dejan de apuntar a la evidencia | Se validaron los enlaces locales y las [referencias de las 28 funciones](../../../tests/Unit/TraceabilityTest.php). Las excepciones del análisis de secretos que identifican revisiones históricas conservan sus rutas de origen. |

La comparación de rutas comprueba el registro HTTP. Las pruebas de acceso y denegación verifican las decisiones de autorización en ejecución. Las pruebas con avisos históricos usan la cola síncrona de Laravel en un entorno aislado. No reproducen una actualización simultánea de varios servidores.

## Actualización

La [guía local](../../../docs/incorporacion-y-evaluacion-sgsi.md#actualizar-un-entorno-local-existente) indica cómo reconstruir la carga de clases y los recursos de interfaz. El traslado de directorios no requiere migraciones propias. Para volver a la versión previa, restaura conjuntamente los archivos de PHP y de interfaz y repite la preparación de la aplicación. Conserva PostgreSQL, los archivos privados y los trabajos pendientes.

## Resultados locales

- Pest completó 457 pruebas y 11.518 aserciones en PostgreSQL aislado. Una copia sin los cambios locales previos de los seeders completó sus 455 pruebas.
- Vitest completó 189 casos. La comprobación de tipos de Vue y la compilación de Vite finalizaron correctamente.
- Playwright completó 168 recorridos generales y 20 con datos de ejemplo en escritorio y móvil. Siete combinaciones se omiten por dispositivo o por requerir datos de ejemplo.
- Pint, Larastan y la validación estricta de OpenSpec finalizaron sin errores. Se comprobaron 682 enlaces locales de las guías, especificaciones y documentos del proyecto.
