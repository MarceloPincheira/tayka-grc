## ADDED Requirements

### Requirement: Carga de ejemplos bajo demanda

La instalación SHALL mantener los datos de ejemplo fuera de la carga predeterminada y ofrecer una carga explícita.

#### Scenario: Inicialización predeterminada y carga voluntaria

- **WHEN** se ejecuta la carga predeterminada en una instalación sin ejemplos
- **THEN** no se insertan sociedades, controles ni eventos de carga de ejemplo
- **AND** al ejecutar explícitamente ReviewSeeder se insertan escenarios ficticios vinculados al oficial existente
