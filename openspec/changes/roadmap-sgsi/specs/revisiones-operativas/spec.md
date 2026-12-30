# Spec Delta

## Purpose

Coordinar las revisiones de excepciones, proveedores y accesos, documentar los escalamientos y aprovechar la experiencia de casos anteriores.

## ADDED Requirements

### Requirement: 5.6 Excepciones y controles compensatorios
Tayka GRC SHALL vincular cada excepción con su justificación, alcance, límites, decisión, vigencia, controles compensatorios, responsables, evidencias y próxima revisión.

#### Scenario: Revisar una excepción aprobada
- **WHEN** el comité aprueba una excepción temporal sujeta a una medida compensatoria
- **THEN** se conserva la decisión y el oficial puede consultar el cumplimiento de la medida y recibe un aviso antes del vencimiento.

#### Scenario: Pérdida de la compensación
- **WHEN** deja de cumplirse la condición de respaldo acordada
- **THEN** se avisa al oficial y se solicita una nueva revisión sin prolongar la excepción ni declarar cumplido el control original.

### Requirement: 5.7 Escalamiento de pendientes
Tayka GRC SHALL señalar al oficial los pendientes que alcanzan los plazos de escalamiento y registrar sus gestiones, decisión, motivo, destinatarios y fecha.

#### Scenario: Escalamiento confirmado
- **WHEN** el oficial revisa las gestiones previas y decide escalar un atraso a un destinatario autorizado
- **THEN** se registra la decisión y el destinatario recibe un único aviso vinculado al pendiente aunque se reintente el envío.

#### Scenario: Atraso sin decisión
- **WHEN** se alcanza el plazo y el oficial aún no ha decidido si escala
- **THEN** el caso queda visible para el oficial sin notificar automáticamente a la jefatura ni modificar el vencimiento.

### Requirement: 5.8 Reevaluación de proveedores
Tayka GRC SHALL programar reevaluaciones según la criticidad y vigencia de cada relación de servicio por sociedad, conservando criterios, responsable, respaldo, resultado y próxima fecha.

#### Scenario: Seguimiento de una reevaluación
- **WHEN** llega la fecha prevista y el responsable registra deficiencias en el servicio
- **THEN** puede vincular las acciones necesarias, consultar la evaluación anterior y programar la siguiente.

#### Scenario: Proveedor compartido
- **WHEN** termina la relación de servicio de una sociedad y otra la mantiene activa
- **THEN** cesan las nuevas convocatorias de la relación finalizada y se conservan su historial y el calendario independiente de la otra sociedad.

### Requirement: 5.9 Recertificación de accesos
Tayka GRC SHALL permitir campañas periódicas para revisar permisos efectivos por persona, recurso, alcance y vigencia y registrar quién decide mantenerlos, modificarlos o revocarlos y con qué fundamento.

#### Scenario: Revocación comprobada
- **WHEN** el revisor solicita retirar un permiso y se confirma su revocación efectiva mediante el flujo autorizado
- **THEN** la campaña conserva la concesión revisada, la decisión y la comprobación del retiro con sus respectivas fechas.

#### Scenario: Cambio pendiente de comprobación
- **WHEN** un tercero informa que aprobó la baja sin acreditar su ejecución
- **THEN** la revisión queda pendiente hasta comprobar el retiro efectivo del permiso.

#### Scenario: Privilegios propios
- **WHEN** el oficial intenta aprobar un cambio de sus propios privilegios durante la campaña
- **THEN** se deniega la autoaprobación y la solicitud sigue pendiente de la decisión del comité.

### Requirement: 5.10 Cuestionarios asistidos mediante MCP
Tayka GRC SHALL permitir sugerencias opcionales de respuesta mediante MCP basadas en fuentes autorizadas del mismo alcance, con referencias verificables y revisión humana antes de cualquier entrega.

#### Scenario: Respuesta respaldada
- **WHEN** el titular autoriza el cotejo de una pregunta con respuestas aprobadas y evidencias vigentes
- **THEN** recibe un borrador con sus fuentes y versiones que puede editar o descartar sin aprobarlo ni enviarlo a terceros.

#### Scenario: Fuente vencida o excluida
- **WHEN** el único respaldo caducó o el titular excluyó su contenido del envío
- **THEN** se omite esa fuente, se señala la falta de respaldo utilizable y se permite continuar manualmente.

### Requirement: 5.11 Lecciones aprendidas
Tayka GRC SHALL permitir registrar y consultar lecciones aprendidas de incidentes, auditorías y correcciones, vinculando causa, resultado, recomendación, responsable y acciones de mejora con su origen.

#### Scenario: Aplicar una lección previa
- **WHEN** el responsable encuentra una lección pertinente al revisar otro caso autorizado
- **THEN** puede vincularla al nuevo caso y seguir la mejora acordada sin alterar el expediente anterior.

#### Scenario: Consulta restringida
- **WHEN** una persona sin acceso al caso de origen busca la lección o intenta abrirla por su identificador
- **THEN** se impide la consulta sin revelar fragmentos, adjuntos ni referencias al caso.
