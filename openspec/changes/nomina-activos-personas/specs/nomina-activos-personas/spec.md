# Spec Delta

## Purpose

Mantener una nómina operativa única y consultarla como activos de personas.

## ADDED Requirements

### Requirement: Nómina operativa desde el directorio
El sistema SHALL permitir al oficial buscar por nombre, empresa de ejercicio y cargo vigente y asignar cargos desde la ficha personal existente.

#### Scenario: Alta sin cuenta
- **WHEN** el oficial crea una ficha sin cuenta ni cargo
- **THEN** la ficha indica que falta un cargo vigente y permite asignarlo a la persona seleccionada con el formulario habitual
- **AND** la asignación aparece en el directorio al entrar en vigor sin conceder permisos de acceso

### Requirement: Personas en Activos
El sistema SHALL derivar la vista de personas de las asignaciones vigentes en las empresas autorizadas sin insertar activos de información o sistemas.

#### Scenario: Cargos y empresas simultáneos
- **WHEN** una persona ejerce varios cargos o funciones vigentes en una o varias empresas
- **THEN** aparece una vez por empresa con cada cargo diferenciado una sola vez, incluso sin cuenta
- **AND** se puede filtrar por empresa, nombre y cargo y abrir la ficha correspondiente

#### Scenario: Cambio y baja
- **WHEN** se consulta tras corregir un nombre, iniciar o finalizar una asignación o dar de baja una persona
- **THEN** se muestran los nombres actuales y solo cargos vigentes de personas activas
- **AND** la ficha histórica se conserva en Organización aunque la persona ya no aparezca en Activos

### Requirement: Acceso mínimo al inventario de personas
El servidor SHALL exigir acceso al inventario y a los cargos de la nómina para mostrar personas, y registrar la consulta.

#### Scenario: Permiso limitado
- **WHEN** un usuario con permisos de inventario pero sin acceso a las asignaciones intenta abrir directamente la vista de personas
- **THEN** el servidor deniega el acceso y la vista general omite los datos personales

#### Scenario: Consulta autorizada
- **WHEN** el oficial consulta los activos de personas
- **THEN** recibe solo identificador personal, nombre, referencia de empresa de ejercicio y cargos
- **AND** la bitácora identifica la consulta sin guardar nombres ni datos de contacto
