## Purpose

Cada aviso que ofrece navegación debe abrir el recurso de trabajo autorizado.

## ADDED Requirements

### Requirement: Destino según estado, versión y acceso
El sistema SHALL resolver en el servidor el destino documental del aviso nuevo o histórico al mostrarlo y al abrirlo, a partir del origen autorizado.

#### Scenario: Aprobación anterior a la publicación
- **WHEN** un gestor abre desde la bandeja, la campana o el resumen un aviso de una versión aprobada pendiente de publicación
- **THEN** se abre el detalle de esa versión con la acción de publicación visible antes de la vista previa cuando corresponda, sin publicar ni confirmar una lectura automáticamente

#### Scenario: Lector sin acceso a la versión
- **WHEN** el aviso de aprobación es visible pero su destinatario aún no tiene acceso al documento o ya dejó de estar vigente
- **THEN** el aviso informa de su estado sin flecha ni promesa de apertura y la persona puede marcarlo leído

#### Scenario: Lectura y revisión
- **WHEN** una persona puede leer la versión publicada o tiene una revisión programada que puede consultar
- **THEN** el aviso de lectura o aprobación abre la versión vigente indicada en el lector y el de revisión abre la ficha de esa versión en revisión documental

#### Scenario: Evidencia vencida o archivo dañado
- **WHEN** una alerta corresponde a una evidencia vencida o a una versión con problemas de integridad
- **THEN** se abre su solicitud autorizada si está disponible y se evita enviar a un listado vacío o prometer acceso al archivo dañado

#### Scenario: Acción de capacitación u otro origen
- **WHEN** una persona abre una convocatoria de capacitación o un aviso con un destino interno válido
- **THEN** se accede al curso asignado o al registro correspondiente, conservando los enlaces específicos válidos de los otros módulos

#### Scenario: Pestaña de trabajo
- **WHEN** el aviso corresponde a la entrega de un paquete o a un cambio de autenticador
- **THEN** el destino es la pestaña de entregas del cuestionario o la de seguridad del perfil, respectivamente

#### Scenario: Revalidación y seguimiento
- **WHEN** se anuncia un cambio en los respaldos de una entrega o respuesta, un traslado o una baja de personal
- **THEN** se indica la entrega o pregunta que revisar, la pestaña de revisiones de acceso o la ficha de la persona según el evento

### Requirement: Apertura honesta y segura
Las superficies de avisos SHALL diferenciar un aviso informativo de uno navegable sin revelar destinos no autorizados.

#### Scenario: Aviso sin destino
- **WHEN** un aviso carece de destino válido
- **THEN** la bandeja, la campana y el resumen permiten distinguir la información de una acción sin enlaces engañosos y mantienen el marcado manual

#### Scenario: Control en cada apertura
- **WHEN** se pierde el acceso, cambia el estado o se intenta indicar otro destino desde el navegador
- **THEN** se revalida el origen, se descarta el destino enviado por el cliente, se deniega el acceso ajeno y la lectura del aviso propio es idempotente
