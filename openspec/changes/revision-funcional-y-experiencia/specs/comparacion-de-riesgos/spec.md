## Purpose

Comparar escenarios de diferentes métodos conservando el contexto, el denominador y las coordenadas de cada riesgo.

## ADDED Requirements

### Requirement: Exploración y priorización
La lista SHALL respetar método y empresa al abrir la matriz desde Resumen, identificar el paso a datos vigentes y conservar la selección, la búsqueda y el orden al volver de una ficha.

#### Scenario: Cambio de vista
- **WHEN** se elige Por activo y se regresa de consultar una ficha o se limpia una búsqueda sin filas
- **THEN** se mantienen método y orden, el estado de evaluación solo afecta a la lista y una escala ausente se resuelve sin errores

#### Scenario: Empresa del alcance
- **WHEN** solo se filtra por un alcance del panel y se abre la matriz
- **THEN** se conserva la empresa a la que pertenece el alcance y se indican las diferencias entre vistas

#### Scenario: Denominadores diferentes
- **WHEN** se ordena por puntaje de mayor a menor
- **THEN** se compara el porcentaje del máximo indicado, se explica el criterio y 4 de 4 precede a 12 de 25, manteniendo ambos puntajes originales

### Requirement: Matrices legibles
Las matrices SHALL mostrar las cinco columnas completas en escritorio a 1280 y 1366 px, adaptarse al móvil y conservar los ejes de ambas fases.

#### Scenario: Escala habitual
- **WHEN** se consulta una escala de cinco niveles en escritorio o móvil
- **THEN** las coordenadas, colores de base y contadores siguen siendo legibles y accesibles sin cortes silenciosos

#### Scenario: Escala grande
- **WHEN** se consulta la escala simple de cien niveles
- **THEN** se limita el trabajo de representación, se explican los ejes resumidos y la ausencia de bandas cuando proceda, y se mantienen accesibles las coordenadas ocupadas de ambas fases con sus conteos y promedios

#### Scenario: Acceso por voz a los contadores
- **WHEN** el contador se consulta en una pantalla estrecha
- **THEN** el nombre accesible contiene las etiquetas y valores que se ven en la celda, manteniendo las cinco columnas
