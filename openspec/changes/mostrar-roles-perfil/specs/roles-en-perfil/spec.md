## Purpose

Permitir que la persona identifique sus roles en la plataforma desde su propio perfil con el menú lateral cerrado.

## ADDED Requirements

### Requirement: Roles de la sesión en Mi perfil

El sistema SHALL mostrar los roles de plataforma que el servidor comunica para la cuenta autenticada, en modo de consulta y con etiquetas legibles.

#### Scenario: Una cuenta con un rol o varios
- **WHEN** se visita Mi perfil o se cambia de pestaña
- **THEN** la cabecera muestra el nombre de cada rol asignado con el rótulo en singular o plural, sin editar ni enviar estos valores
- **AND** en 320 px con texto ampliado los nombres caben sin corte ni desplazamiento lateral

#### Scenario: Sin roles
- **WHEN** la cuenta no tiene roles de plataforma asignados
- **THEN** se muestra «Sin rol asignado» sin deducir roles de cargos, permisos o rutas disponibles

#### Scenario: Aislamiento
- **WHEN** la dirección incluye identificadores o roles de otra cuenta
- **THEN** la información procede solo de la sesión autenticada y se conserva el requisito de segundo factor
