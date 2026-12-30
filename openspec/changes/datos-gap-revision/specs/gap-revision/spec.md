## ADDED Requirements

### Requirement: Datos sintéticos de revisión GAP

La carga local SHALL incorporar una empresa de prueba con evaluaciones de madurez, riesgo por activo y riesgo por proceso.

#### Scenario: Alcance de práctica completo
- **WHEN** un oficial ejecuta la carga de práctica sobre el catálogo instalado
- **THEN** cada control del Anexo A del escenario tiene una evidencia sintética vigente, niveles actual, proyectado y objetivo y un riesgo vinculado con evaluaciones inherente y residual
- **AND** los riesgos usan los factores del método correspondiente y el GAP muestra los niveles al filtrar la empresa de práctica

#### Scenario: Carga repetida
- **WHEN** se repite la carga
- **THEN** se conserva una única empresa de práctica y las evaluaciones existentes
