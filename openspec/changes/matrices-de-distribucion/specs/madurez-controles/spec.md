## ADDED Requirements

### Requirement: Resumen estable de las evaluaciones de un control

La tabla de Madurez SHALL conservar la alineación de sus columnas al cambiar la expansión de un control. La fila de resumen SHALL mostrar nivel actual, proyectado, objetivo y brecha, aunque los alcances estén colapsados.

#### Scenario: Un solo alcance evaluado
- **WHEN** se muestra el control con sus alcances colapsados
- **THEN** la fila de resumen contiene los valores exactos de la evaluación y sus columnas quedan en la misma posición al expandirla

#### Scenario: Alcances con resultados diferentes
- **WHEN** hay varios resultados registrados para un control
- **THEN** la fila de resumen muestra los valores comunes o sus rangos, y cualquier proyección parcial indica cuántos alcances la tienen
