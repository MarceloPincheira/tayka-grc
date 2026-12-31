# Identidad corporativa

## Purpose

Mantener una identidad opcional común y un directorio exclusivo de empresas operativas para todas las funciones del GRC.

## ADDED Requirements

### Requirement: Un solo grupo opcional
El GRC SHALL gestionar una única identidad corporativa opcional en Organización, independiente de las empresas y de la custodia.

#### Scenario: Alta y edición
- **WHEN** se configura, cambia o desactiva el grupo
- **THEN** se controlan autorización y revisión, y se admite como máximo un grupo por instalación y una empresa real como custodia opcional de documentos nuevos
- **AND** no se puede registrar o renombrar una empresa con la identidad del grupo o su alias exacto con prefijo Grupo, ni configurar el grupo con la identidad de una empresa
- **AND** una sociedad de nombre más largo que contenga la palabra Grupo sigue siendo válida

#### Scenario: Declaraciones
- **WHEN** se publica una declaración
- **THEN** se usa el único nombre configurado en el servidor y se rechaza otro nombre enviado por el cliente
- **AND** se conserva el nombre histórico de las versiones firmadas y sus certificados sin ofrecerlo como segundo grupo vigente

### Requirement: Solo empresas como destino
El sistema SHALL ofrecer solo sociedades autorizadas en selectores, recuentos, asignaciones y filtros de empresas.

#### Scenario: Con grupo
- **WHEN** se crea una obligación con grupo configurado, incluso sin custodia central
- **THEN** se proponen todas las empresas autorizadas con excepciones por casilla, y al editar se recuperan solo las seleccionadas
- **AND** el alcance colectivo de un control es una acción separada de la selección individual

#### Scenario: Sin grupo
- **WHEN** se opera sin grupo, incluso si existen declaraciones históricas
- **THEN** se muestran las empresas sin deducir otro grupo ni activar acciones colectivas de grupo por el historial
- **AND** en una obligación se selecciona inicialmente la única empresa disponible, o se solicita una selección explícita cuando hay varias

### Requirement: Rectificación sin pérdida de información
La rectificación SHALL ser explícita, auditable y atómica sin alterar permisos ni los documentos u obligaciones existentes.

#### Scenario: Custodio duplicado
- **WHEN** se confirma una ficha que reproduce la identidad del grupo y solo actúa como custodia predeterminada
- **THEN** se archiva su información fuera del directorio operativo, se cambia la custodia a la empresa legítima elegida y se preservan datos e historia
- **AND** se rechazan fichas con dependencias adicionales, destinos inexistentes, identidades ambiguas o revisiones obsoletas sin cambios parciales

#### Scenario: Revisión de acceso documental tras rectificar la custodia
- **WHEN** se listan o revalidan consultas de evidencia y se procesan adjuntos
- **THEN** el listado incluye solo resúmenes del actor, no se transmiten referencias internas y se mantiene la comprobación del permiso de lectura al consultar un archivo
- **AND** se incluye cada entrada de OCR en las comprobaciones de autorización y el controlador delega el acceso a datos
