## Context

Conviven tablas PrimeVue, tablas nativas con agrupación, listas adaptables y una bitácora paginada. El contenedor de lectura puede perder altura al filtrar.

## Goals / Non-Goals

Mantener el orden inicial y los datos de origen. Los ejes de los mapas de calor, documentos editables y salidas de impresión conservan su significado y orden original.

## Decisions

Usar controles compartidos de diseño y claves explícitas sobre las filas filtradas. Ordenar en el servidor cuando hay paginación. En columnas de acciones se compara la operación disponible y, si es constante, el registro asociado. Conservar los vínculos a los hijos de cada grupo. Reservar espacio para el resultado más corto bajo el filtro. Evitar cálculos monetarios o de puntajes a partir de etiquetas formateadas.

## Risks / Trade-offs

El número de columnas varía por permiso o método. Comprobar tanto teclado como anchos pequeños. Repetir las pruebas de carga con datos sintéticos en un entorno aislado. Registrar alcance y pendientes de la revisión en la auditoría.
