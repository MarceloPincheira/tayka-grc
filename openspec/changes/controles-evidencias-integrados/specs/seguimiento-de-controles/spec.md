## Purpose

Dar al oficial y al responsable una vista coherente del trabajo pendiente y de la evidencia que respalda cada control.

## ADDED Requirements

### Requirement: Lectura operativa del control
La vista Estado de controles SHALL distinguir la implementación del grupo, su verificación y la cantidad de solicitudes visibles con respaldo aprobado y vigente respecto de las requeridas a la fecha. Mostrará el cargo responsable y la próxima revisión.

#### Scenario: Respaldo pendiente o vencido
- **WHEN** un control está implementado y una solicitud carece de respaldo válido
- **THEN** conserva la implementación, muestra la verificación calculada por separado y excluye esa solicitud del numerador
- **AND** cuenta cada solicitud visible iniciada una sola vez aunque haya varios archivos o correcciones

#### Scenario: Alcances y períodos
- **WHEN** hay más de un servicio o empresa
- **THEN** el usuario puede comparar y abrir cada alcance visible sin alterar el total corporativo al filtrar
- **AND** distingue controles excluidos, sin solicitudes y con información parcial

#### Scenario: Un alcance
- **WHEN** se abre un control con un único alcance visible desde Estado de controles
- **THEN** se accede de inmediato a su ficha, sin repetir información en un panel previo

### Requirement: Trabajo contextual autorizado
La ficha SHALL ofrecer Resumen, Implementación, Evidencias, Documentos, Riesgos e Historial con las acciones y datos que correspondan a la sesión.

#### Scenario: Ciclo de la solicitud
- **WHEN** un usuario habilitado solicita o programa un respaldo en la ficha, abre una solicitud, adjunta, corrige, observa o aprueba
- **THEN** puede hacerlo sin abandonar Controles y al terminar vuelve al contexto elegido con los datos actualizados
- **AND** se conservan los formularios de evaluación, reutilización, vínculos y consulta histórica

#### Scenario: Solicitud desde un alcance
- **WHEN** el oficial crea una solicitud desde la ficha y selecciona varios alcances
- **THEN** la tarea incluye el alcance de origen y puede incluir otros alcances autorizados
- **AND** desde Seguimiento se mantiene la selección libre de alcances autorizados

#### Scenario: Identificar el control al solicitar evidencia
- **WHEN** se eligen controles en Solicitar evidencia
- **THEN** cada opción empieza con el código y nombre del control
- **AND** un control con una sola opción se muestra sin empresa, servicio ni fechas
- **AND** si varias opciones tienen el mismo código y nombre, se indica el alcance en una segunda línea y se muestra el período solo si la empresa y el servicio también coinciden
- **AND** la búsqueda conserva empresa, servicio y código e incorpora el nombre del control
- **AND** se conservan el identificador de cada alcance, las fechas válidas y el alcance obligatorio al abrir desde una ficha

#### Scenario: Acceso limitado
- **WHEN** la cuenta tiene visibilidad parcial o carece de permisos sobre un archivo, riesgo, solicitud o decisión
- **THEN** se restringen los datos, el recuento y las operaciones en el servidor sin revelar registros ajenos
- **AND** un enlace inexistente o no autorizado informa que el destino no está disponible

### Requirement: Seguimiento y agenda
Evidencias SHALL mantener una vista transversal con programaciones y reglas y permitir filtrar solicitudes por empresa, control, responsable, período y estado.

#### Scenario: Priorización
- **WHEN** el oficial consulta Seguimiento
- **THEN** puede localizar atrasos, revisiones pendientes y próximos vencimientos, reconocer el responsable y abrir la acción permitida conservando el lote y los filtros

#### Scenario: Continuidad de destinos
- **WHEN** el responsable abre una entrega desde Mi trabajo o una solicitud desde Seguimiento
- **THEN** accede al mismo registro y puede actuar según sus permisos
- **AND** si puede ver el control accede directamente a la ficha de su alcance desde la solicitud, aun antes de aprobarla

#### Scenario: Identificar los controles de una programación
- **WHEN** el oficial abre los detalles de una programación de evidencias
- **THEN** cada control autorizado se identifica por código y nombre
- **AND** el alcance aparece en una segunda línea solo si el control se repite entre las opciones visibles de esa programación
- **AND** el período solo distingue alcances del mismo control que tengan la misma empresa y servicio
- **AND** se puede buscar la programación por el nombre del control, además del código y los datos existentes
- **AND** las referencias no disponibles conservan un aviso genérico sin revelar su contenido
