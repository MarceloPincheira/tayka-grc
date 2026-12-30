## ADDED Requirements

### Requirement: Comparación simultánea de riesgo inherente y residual

El escenario SHALL mostrar las matrices inherente y residual actual al mismo tiempo, con rótulos diferenciados y una marca por evaluación.

#### Scenario: Activo con el mismo valor CID
- **WHEN** el riesgo inherente y residual comparten el valor CID pero tienen coordenadas distintas
- **THEN** cada matriz destaca únicamente la posición y el puntaje de su evaluación

#### Scenario: Proceso con protección
- **WHEN** el residual aplica un factor de protección
- **THEN** su cuadrícula muestra los puntajes ajustados y el inherente conserva los puntajes anteriores a la protección

#### Scenario: Evaluación parcial
- **WHEN** falta el riesgo residual
- **THEN** la fase residual muestra su estado pendiente y el riesgo inherente permanece visible

#### Scenario: Escenario en pantalla estrecha
- **WHEN** las matrices no caben lado a lado
- **THEN** se apilan conservando sus rótulos y sin ensanchar la página
