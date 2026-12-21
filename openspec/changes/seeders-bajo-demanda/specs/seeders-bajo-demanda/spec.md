## ADDED Requirements

### Requirement: Carga de ejemplos bajo demanda

La instalación SHALL mantener los datos de ejemplo fuera de la carga predeterminada y ofrecer una carga explícita.

#### Scenario: Inicialización predeterminada y carga voluntaria

- **WHEN** se ejecuta la carga predeterminada en una instalación sin ejemplos
- **THEN** no se insertan sociedades, controles ni eventos de carga de ejemplo
- **AND** al ejecutar explícitamente ReviewSeeder se insertan escenarios ficticios vinculados al oficial existente

#### Scenario: Datos base y fuentes ISO

- **WHEN** se ejecuta la carga predeterminada repetidamente
- **THEN** se mantienen los roles estructurales sin duplicados ni datos de ejemplo
- **AND** si se configura una fuente ISO autorizada se importa usando el validador existente
- **AND** si la fuente configurada no se puede leer se informa un error y no se simula una importación exitosa
