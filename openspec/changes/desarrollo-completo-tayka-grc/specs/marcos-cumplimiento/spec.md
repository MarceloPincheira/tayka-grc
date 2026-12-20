# Spec Delta

## Purpose

Mantener marcos, aplicabilidad y cumplimiento del SGSI único, preservando el contexto histórico y la cobertura corporativa.

## ADDED Requirements

### Requirement: Catálogos y ediciones
El sistema SHALL distinguir requisitos de ISO 27001 y controles del Anexo A, conservar sus ediciones históricas y mostrar orientación ISO 27002 junto con la medida, responsable y documentos asociados, sin duplicar controles.

#### Scenario: Consulta histórica
- **WHEN** se consulta una evaluación de un control
- **THEN** se identifica la edición del catálogo que sustentó esa evaluación.

#### Scenario: Consulta de orientación ISO 27002
- **WHEN** se consulta la orientación disponible para un control
- **THEN** se presenta con su medida implementada, responsable y documentos asociados sin añadir otro control al conteo.

### Requirement: CIS Controls y Benchmarks
El sistema SHALL registrar la edición y el grupo de implementación de CIS Controls por alcance, medir el avance de las salvaguardas seleccionadas y registrar resultados de Benchmarks por tecnología, activo, perfil, versión, fecha y fuente.

#### Scenario: Resultado de Benchmark
- **WHEN** se carga manualmente o importa una prueba de Benchmark
- **THEN** se distingue conformidad, fallo, excepción o falta de evaluación.

#### Scenario: Salvaguardas excluidas
- **WHEN** se consulta el avance de CIS Controls
- **THEN** se muestran las salvaguardas seleccionadas y las excluidas del alcance.

### Requirement: Madurez por control
El sistema SHALL mostrar en un radar los niveles actual y objetivo de 0 a 5, brecha, justificación y evidencia por control.

#### Scenario: Control sin evaluar
- **WHEN** se calcula el promedio de madurez
- **THEN** se muestran por separado los controles sin evaluar y se excluyen del promedio.

#### Scenario: Consultar la evaluación desde el detalle del control
- **WHEN** se abre una decisión aplicable desde Cobertura, Aplicabilidad o la tabla de Madurez
- **THEN** el detalle muestra sin desplegar el formulario la última evaluación de esa decisión a la fecha consultada, con fecha, nivel actual, objetivo, brecha, justificación y referencias autorizadas.
- **AND** el nivel cero cuenta como evaluación. Si la última evaluación carece de niveles, el detalle lo indica sin recuperar niveles de otra evaluación o alcance.

#### Scenario: Registrar una nueva evaluación a partir de la anterior
- **WHEN** una persona autorizada despliega el formulario de evaluación
- **THEN** se proponen la implementación, cargo, medida, justificación y niveles de la última evaluación consultada. Solo se seleccionan el documento y la evidencia originales si siguen disponibles para el registro de hoy.
- **AND** sin evaluación previa los campos de madurez quedan vacíos. Un respaldo ausente o vencido no se sustituye automáticamente por otro.
- **AND** guardar añade una evaluación, conserva las anteriores y actualiza el detalle y la próxima precarga conforme a la fecha de consulta.

### Requirement: Alcance corporativo y aplicabilidad
El sistema SHALL mantener un SGSI para el grupo, identificadores corporativos únicos y decisiones de aplicabilidad con procesos, partes interesadas, necesidades y exclusiones justificadas por empresa, servicio y período.

#### Scenario: Consulta de aplicabilidad
- **WHEN** se consulta un control por filial
- **THEN** se muestra la decisión corporativa de aplicabilidad y su justificación para el alcance pertinente sin duplicar el control.

### Requirement: SoA, obligaciones y correspondencias
El sistema SHALL relacionar la declaración de aplicabilidad con obligaciones legales y controles equivalentes de otros marcos; las vistas de SoA y obligaciones SHALL admitir filtros por país, empresa y alcance.

#### Scenario: Campos acordados de aplicabilidad
- **WHEN** se revisa una entrada de la SoA
- **THEN** se muestran control, alcance, aplicabilidad, justificación, estado, responsable, evidencia y revisión.

#### Scenario: Campos acordados de la matriz legal
- **WHEN** se filtran las obligaciones por país, empresa y alcance
- **THEN** cada resultado autorizado identifica norma, artículo, país, empresa, alcance, obligación, control, responsable, vigencia, evidencia y estado.

#### Scenario: Reutilización de evidencia
- **WHEN** se propone reutilizar una evidencia para controles relacionados
- **THEN** solo se considera respaldo suficiente donde cubra el período y alcance exigidos.

### Requirement: Cobertura e implementación separadas de verificación
El sistema SHALL calcular la implementación corporativa sobre todas las filiales incluidas en el alcance y evaluar por separado la suficiencia y vigencia del respaldo.

#### Scenario: Matriz de cobertura
- **WHEN** se consulta la matriz de cobertura
- **THEN** se presentan controles en filas y empresas o alcances en columnas, con aplicabilidad, implementación y respaldo por celda.

#### Scenario: Filtro de filial
- **WHEN** cuatro de cinco filiales han implementado el control y se filtra por una filial
- **THEN** la cobertura corporativa sigue siendo 80 % y el control permanece en proceso; el detalle respeta los permisos.

#### Scenario: Vencimiento del único respaldo suficiente
- **WHEN** vence el último respaldo suficiente de una filial que implementó el control
- **THEN** la verificación de la filial y del grupo queda pendiente y el estado de implementación se conserva.

### Requirement: Seguimiento manual
El sistema SHALL permitir registrar el seguimiento de controles manualmente.

#### Scenario: Falta de integración automática
- **WHEN** no existe una integración de seguimiento automático
- **THEN** una persona autorizada puede registrar el estado del control y su respaldo manualmente.
