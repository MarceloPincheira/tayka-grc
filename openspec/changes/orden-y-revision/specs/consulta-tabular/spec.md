## Purpose

Permitir comparar las filas autorizadas sin perder su contexto ni el lugar de lectura.

## ADDED Requirements

### Requirement: Orden por cualquier cabecera de datos
La aplicación SHALL ofrecer orden ascendente y descendente en cada columna de tablas y listados con cabecera interactivos, incluidas las columnas de gestión, en escritorio y móvil. La interfaz SHALL indicar el sentido activo y permitir el uso del teclado.

#### Scenario: Cambio de orden
- **WHEN** se activa una columna dos veces
- **THEN** se aplica primero el sentido ascendente y luego el descendente, manteniendo filtros, filas relacionadas y totales, y comparando cifras, fechas y textos según su valor
- **AND** al cambiar de columna comienza un orden nuevo sin alterar datos, permisos ni ejes de gráficos

#### Scenario: Orden con teclado en Responsabilidades
- **WHEN** se recorre la cabecera de la matriz RACI en ambos sentidos con el teclado
- **THEN** el botón de orden enfocado queda visible entre la primera columna fija y el borde del área de desplazamiento

#### Scenario: Bitácora paginada
- **WHEN** se ordenan eventos
- **THEN** se ordena el conjunto autorizado antes de paginar y se conserva el criterio en los enlaces
- **AND** el servidor valida columna y dirección con listas cerradas
- **AND** al avanzar o retroceder entre páginas, las nuevas entradas de bitácora, incluida la propia lectura, no desplazan ni repiten eventos de la consulta en curso
- **AND** ordenar conserva los filtros aplicados sin enviar los campos aún en edición y el enlace anterior funciona incluso si la consulta está vacía

#### Scenario: Registro de inventario
- **WHEN** se consulta una ficha de clientes desde una empresa o se ordenan contratos e integraciones por registro
- **THEN** el filtro de empresa solo se aplica a registros con empresa y se compara el título mostrado en cada fila
- **AND** las vistas guardadas del inventario reflejan el orden activo, permiten recuperar el orden original y admiten las vistas anteriores por nombre

### Requirement: Estabilidad al filtrar
El filtro de estado de evaluación SHALL afectar únicamente a los escenarios, conservando la posición de lectura, el foco y las matrices.

#### Scenario: Resultados cortos y vacíos
- **WHEN** se cambia o limpia el estado en una página desplazada, incluso al elegir un estado sin resultados
- **THEN** el selector sigue en la misma posición, los recuentos se actualizan y se puede volver al listado sin desplazamiento forzado
- **AND** al limpiar una búsqueda combinada con el estado, el foco vuelve al selector de los escenarios
