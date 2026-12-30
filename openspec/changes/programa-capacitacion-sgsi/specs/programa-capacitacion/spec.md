## Purpose

Facilitar formación de seguridad accesible, vinculada a la nómina y con evidencia individual por versión de contenido.

## ADDED Requirements

### Requirement: Convocatoria a partir de la nómina
El sistema SHALL usar personas vigentes de la empresa autorizada, sin duplicar convocatorias y conservando el seguimiento histórico.

#### Scenario: Selección y altas posteriores
- **WHEN** el gestor combina áreas y cargos, publica y después actualiza participantes
- **THEN** ve las coincidencias de cualquiera de los filtros, se agrega solo a quienes faltan y se conservan resultados y bajas históricas

#### Scenario: Separación de empresas y participantes
- **WHEN** consulta alguien sin permiso de gestión ni acceso al conjunto de asignaciones
- **THEN** solo accede a sus propias inscripciones vigentes y no puede actualizar la nómina

### Requirement: Recursos y cuestionario por versión
El sistema SHALL permitir presentación PDF privada, enlace HTTPS opcional y de una a diez preguntas con dos a cuatro opciones y una respuesta correcta por pregunta.

#### Scenario: Material protegido
- **WHEN** se publica una versión con presentación y video
- **THEN** la persona autorizada puede descargar esa presentación y abrir el enlace de forma explícita, sin exponer las claves de corrección

#### Scenario: Intentos individuales
- **WHEN** el inscrito responde una evaluación de la versión vigente
- **THEN** el servidor calcula el porcentaje, registra el intento y su evidencia, permite reintentar si falla y acredita al cumplir todas las condiciones

#### Scenario: Controles de integridad
- **WHEN** se intenta responder por otra persona, usar una versión antigua, alterar el puntaje o publicar preguntas no válidas
- **THEN** se rechaza la operación sin resultados nuevos

### Requirement: Asistencia para preparar preguntas
El sistema SHALL permitir al gestor revisar un fragmento del material de un curso antes de autorizar su uso en una conexión local y editar el borrador devuelto.

#### Scenario: Consentimiento y revisión humana
- **WHEN** se prepara un cuestionario con la asistencia local
- **THEN** se aplica el alcance de la conexión, se excluyen nómina y respuestas internas y la importación no publica preguntas por sí sola

### Requirement: Vigencia de la convocatoria y del material
El sistema SHALL impedir que se acredite una asistencia o evaluación antes del inicio y limitar el acceso al contenido retirado.

#### Scenario: Registros administrativos
- **WHEN** se intenta acreditar antes del inicio o registrar asistencia desde una versión obsoleta
- **THEN** el sistema rechaza el registro y conserva íntegro el historial

#### Scenario: Consulta posterior a la sustitución
- **WHEN** una persona inscrita sin permiso de consulta general visita la campaña
- **THEN** ve solo los recursos vigentes y sus propios intentos, aunque conozca el enlace del PDF anterior

#### Scenario: Preparación desde la campaña
- **WHEN** quien gestiona la capacitación abre la asistencia desde la edición del cuestionario
- **THEN** aparece la campaña seleccionada sin entregar texto ni autorizar una conexión y se solicita elegir un destino
