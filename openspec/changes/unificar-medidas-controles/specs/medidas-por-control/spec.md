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
- **AND** la vista general de Medidas conserva la selección libre y los mismos registros

#### Scenario: Prueba por alcance
- **WHEN** se consulta una medida en la ficha
- **THEN** se muestran responsable, última prueba por fecha de ejecución, resultado técnico, estado de revisión y próxima prueba de ese alcance
- **AND** es posible registrar una prueba con evidencia válida desde la ficha y consultar su resultado sin salir de ella
- **AND** sin evidencia se explica qué falta y se orienta a Evidencias, y el modo histórico o de solo lectura oculta las acciones de gestión de medidas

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
