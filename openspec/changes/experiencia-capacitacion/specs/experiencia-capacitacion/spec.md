## Purpose

Hacer comprensible el plan de formación, su publicación y el avance personal desde escritorio y móvil.

## ADDED Requirements

### Requirement: Listado orientado a tareas
La interfaz SHALL distinguir la gestión del plan de los cursos asignados a la cuenta y mostrar plazos y progreso sin revelar información de otras personas.

#### Scenario: Búsqueda en todo el alcance
- **WHEN** la persona busca por nombre o empresa sin distinguir mayúsculas o tildes, elige empresa, año de inicio o sus propios cursos
- **THEN** el servidor aplica los filtros antes de paginar, conserva restricciones de acceso y la interfaz permite volver desde la ficha y limpiar una búsqueda sin resultados

#### Scenario: Perfil personal y de gestión
- **WHEN** una cuenta tiene inscripciones propias además de permisos de gestión
- **THEN** puede pasar del plan con indicadores de su alcance a sus inscripciones vigentes con estado individual, sin mostrar métricas grupales en la vista personal

### Requirement: Publicación guiada
El módulo SHALL separar campaña y participantes, material y evaluación y revisión de la publicación. Debe conservar los datos introducidos y orientar sobre errores.

#### Scenario: Preparar una campaña
- **WHEN** el gestor completa un paso y vuelve desde la revisión
- **THEN** conserva material, archivos, selección y preguntas, puede corregir los datos y solo publica al confirmar el último paso

#### Scenario: Evitar errores
- **WHEN** hay fechas incoherentes, no hay destinatarios o los requisitos son insuficientes
- **THEN** se indica el problema antes de avanzar y la respuesta del servidor permite corregir el formulario

### Requirement: Estudio y seguimiento
El módulo SHALL priorizar el contenido vigente, los requisitos reales para acreditar, el resultado y el certificado, y facilitar la revisión individual por el responsable.

#### Scenario: Persona inscrita
- **WHEN** la persona accede a su curso
- **THEN** identifica la siguiente tarea, diferencia lectura, evaluación y asistencia, ve cuántas preguntas respondió y accede al resultado, reintento o certificado cuando corresponda

#### Scenario: Seguimiento de participantes
- **WHEN** un responsable consulta una campaña
- **THEN** identifica el avance y los pendientes, filtra participantes por nombre, cargo o estado y conserva las acciones de asistencia, evaluación externa, altas, versiones y descargas que le correspondan

#### Scenario: Distinguir el certificado de los archivos de respaldo
- **WHEN** se abre una inscripción aprobada con asistencia o intentos registrados
- **THEN** toda la franja del certificado, incluida su referencia y el botón destacado, descarga el PDF de esa persona desde la misma ruta autorizada
- **AND** los enlaces de evidencia indican su finalidad y el formato real del archivo de asistencia o del intento. Se mantienen separados del certificado y una inscripción pendiente no ofrece el PDF

#### Scenario: Uso en pantalla estrecha
- **WHEN** una persona navega por listado, alta y ficha en móvil o escritorio
- **THEN** las acciones son alcanzables con teclado, hay etiquetas y mensajes textuales y no existe desbordamiento horizontal de página

#### Scenario: Comprobar el ejemplo en el estado local
- **WHEN** se carga expresamente la campaña sintética en la instalación local actual
- **THEN** la empresa y el curso se identifican como prueba, se ve una aprobación y un pendiente, se puede descargar el PDF de la aprobación y el ejemplo no se instala automáticamente en otras bases
