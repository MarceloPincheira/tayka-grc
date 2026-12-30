## Purpose

Registrar una sola vez cada medida, gestionarla desde los controles que la aplican y distinguir sus pruebas de la evaluación del control.

## ADDED Requirements

### Requirement: Evaluación con medidas vinculadas
El sistema SHALL obtener las medidas de la decisión aplicable al guardar la evaluación sin exigir al usuario que escriba una descripción. Conservará cargo, implementación, justificación, documento, madurez, evidencia y su validación.

#### Scenario: Varias medidas o ninguna
- **WHEN** se evalúa un control con una o más medidas
- **THEN** el formulario muestra las medidas vinculadas sin campo editable de medida y el servidor conserva sus nombres a la fecha de evaluar, aunque el cliente envíe otro texto
- **AND** sin medidas se informa esa situación y se permite guardar la evaluación justificada sin crear una medida ficticia

#### Scenario: Historial y compatibilidad
- **WHEN** se consultan evaluaciones anteriores, se edita una medida o se vincula otra
- **THEN** se conservan las descripciones originales y las evaluaciones previas, sin convertir texto libre en procedimientos ni alterar sus resultados
- **AND** la ficha, la comparación y el historial distinguen las medidas actuales de lo registrado al evaluar

### Requirement: Gestión desde Implementación
La ficha SHALL mostrar las medidas del alcance y ofrecer agregar, vincular, registrar prueba y evaluar según los permisos y requisitos de cada operación.

#### Scenario: Alta y consulta
- **WHEN** el gestor abre Implementación y agrega una medida
- **THEN** el alcance de origen está incluido y fijo, puede añadir otros habilitados y vuelve a la ficha sin perder su contexto
- **AND** la navegación principal de Controles omite la pestaña Medidas y los enlaces anteriores abren Estado de controles conservando los filtros

#### Scenario: Prueba por alcance
- **WHEN** se consulta una medida en la ficha
- **THEN** se muestran responsable, última prueba por fecha de ejecución, resultado técnico, estado de revisión y próxima prueba de ese alcance
- **AND** es posible registrar una prueba con evidencia válida desde la ficha y consultar su resultado sin salir de ella
- **AND** otra persona autorizada puede resolver la revisión de la prueba desde su historial en la misma ficha
- **AND** sin evidencia se explica qué falta y se orienta a Evidencias, y el modo histórico o de solo lectura oculta las acciones de gestión de medidas

### Requirement: Evaluación de madurez desde la ficha
El formulario SHALL explicar que el nivel actual y el objetivo alimentan la matriz de Madurez del alcance, con la escala de 0 a 5 inspirada en COBIT.

#### Scenario: Selección con evidencia
- **WHEN** hay evidencia aprobada, vigente y accesible para el alcance
- **THEN** se puede elegir el respaldo y los niveles mediante selectores con número, nombre y criterio consultable
- **AND** el análisis detallado organiza cada nivel junto a su motivo y admite un nivel proyectado

#### Scenario: Primera evaluación sin respaldo disponible
- **WHEN** todavía no hay un nivel registrado y falta respaldo válido
- **THEN** el formulario permite guardar la implementación, explica qué falta y permite abrir Evidencias desde la ficha
- **AND** omite los selectores de evidencia y niveles hasta que haya opciones válidas

#### Scenario: Reevaluar la madurez del alcance
- **WHEN** la última evaluación del alcance tiene un nivel registrado, incluido cero
- **THEN** la acción se llama Reevaluar madurez y parte de los niveles registrados cuando hay respaldo disponible
- **AND** guardar actualiza los valores que usa la matriz y conserva la evaluación anterior en el historial
- **AND** si falta evidencia válida, la reevaluación no se puede guardar desde el formulario y se orienta a Evidencias

#### Scenario: Agregar evidencia desde la ficha
- **WHEN** se abre Evidencias en la ficha de un control
- **THEN** Agregar evidencia abre el formulario de una entrega pendiente si hay una única solicitud que la cuenta pueda presentar o corregir
- **AND** si no hay entregas disponibles y la cuenta puede solicitar evidencia, abre el formulario de Evidencias con el control y alcance de origen ya incluidos
- **AND** si hay varias entregas disponibles se ofrece la acción de presentación en cada solicitud para elegir la correcta

### Requirement: Vínculo aditivo seguro
El servidor SHALL permitir asociar una medida existente a otra decisión vigente, aplicable y autorizada aunque ya tenga pruebas, sin duplicar procedimientos ni trasladar pruebas.

#### Scenario: Nuevo vínculo e historial
- **WHEN** se vincula una medida a otro control desde su ficha aun con filtros de pantalla
- **THEN** se crea una sola relación auditada con fecha, se conservan los vínculos anteriores y el nuevo alcance parte sin resultados, con próxima prueba desde la fecha de vínculo como mínimo
- **AND** el vínculo no aparece en consultas previas ni admite pruebas anteriores a su alta

#### Scenario: Denegaciones
- **WHEN** se intenta vincular una medida duplicada, inexistente, fuera de vigencia, excluida o sin autorización en el origen o destino
- **THEN** no se modifica el registro ni se copian datos de otros alcances
- **AND** el selector contiene únicamente opciones autorizadas sin resultados de otros controles y se omite en modo histórico

### Requirement: Benchmarks dentro de Marcos y alcances
El sistema SHALL ofrecer CIS Benchmarks como una sección desplegable de Marcos y alcances para quienes pueden gestionar controles.

#### Scenario: Consulta y enlaces anteriores
- **WHEN** una persona autorizada abre Marcos y alcances
- **THEN** puede desplegar CIS Benchmarks, consultar sus registros y registrar o importar pruebas
- **AND** la navegación principal omite la pestaña Benchmarks y los enlaces anteriores abren Marcos y alcances con CIS Benchmarks desplegado
