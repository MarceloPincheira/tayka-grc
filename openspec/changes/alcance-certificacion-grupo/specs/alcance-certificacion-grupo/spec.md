## ADDED Requirements

### Requirement: Perímetro de certificación

El sistema SHALL identificar al grupo como titular y conservar versiones de la declaración con sus sociedades, independientemente del número de integrantes.

#### Scenario: Ampliación pendiente

- **WHEN** el gestor añade una sociedad a una declaración posterior y registra la solicitud de ampliación
- **THEN** la certificación vigente mantiene la lista anterior hasta registrar la nueva emisión externa
- **AND** se conserva el historial y una sociedad del directorio no se presume certificada

#### Scenario: Grupo de una sociedad

- **WHEN** el grupo incluye una única sociedad
- **THEN** se aplica el mismo proceso de declaración, solicitud y certificación

#### Scenario: Cambio sin facultades o sobre una versión anterior

- **WHEN** el actor solo dispone de acceso a una filial o intenta certificar una versión superada
- **THEN** se rechaza el cambio y se conservan los registros previos

### Requirement: Decisión corporativa y ejecución por sociedad

El sistema SHALL permitir una decisión de aplicabilidad para el perímetro de una declaración y conservar los estados de implementación de cada sociedad.

#### Scenario: Servicio corporativo

- **WHEN** se registra la aplicabilidad para un servicio de todo el grupo
- **THEN** cada sociedad declarada recibe la decisión con el mismo cargo y la misma justificación
- **AND** las evaluaciones, los permisos y los respaldos siguen acotados por sociedad

### Requirement: Sociedad contratante

Tayka GRC SHALL admitir una sociedad contratante opcional en la ficha de la persona y distinguirla de la asignación de cargos.

#### Scenario: Traslado dentro del grupo

- **WHEN** una persona cambia de sociedad contratante dentro del grupo
- **THEN** se conserva el historial laboral y continúan sus cargos hasta que se revisen o terminen explícitamente
- **AND** la baja laboral global revoca los accesos
