## ADDED Requirements

### Requirement: Alta inicial del oficial
La instalación SHALL permitir crear una cuenta oficial desde la consola con contraseña oculta y enrolamiento de segundo factor.

#### Scenario: Crear la cuenta
- **WHEN** se proporciona un correo válido y una contraseña de 14 a 72 bytes
- **THEN** se crea una cuenta oficial activa, sin segundo factor confirmado y con registro de auditoría

#### Scenario: Evitar sobrescribir cuentas
- **WHEN** el correo ya existe o la contraseña es inválida
- **THEN** se rechaza la operación sin modificar cuentas existentes
