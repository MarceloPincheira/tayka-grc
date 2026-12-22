# Spec Delta

## Purpose

Mantener el destino de la consulta al recorrer fichas, asignaciones y expedientes autorizados.

## ADDED Requirements

### Requirement: Contexto de persona

El directorio SHALL distinguir un enlace específico de la entrada general y mantener la identidad de la ficha al consultar sus asignaciones.

#### Scenario: Historial individual

- **WHEN** se abre el historial desde una ficha
- **THEN** solo aparecen asignaciones de esa persona, combinadas con los filtros de empresa y estado, con enlaces a su ficha y a todas las asignaciones
- **AND** al asignarle otro cargo está preseleccionada y al sustituirla se requiere otra persona

#### Scenario: Enlace obsoleto o inválido

- **WHEN** se indica una persona o cuenta no disponible o un identificador ambiguo
- **THEN** se explica la ausencia y se ofrece volver al listado sin mostrar la ficha ni las acciones de otra persona

#### Scenario: Una búsqueda excluye la ficha abierta

- **WHEN** la persona consulta una ficha concreta y filtra el directorio por un término que solo coincide con otra
- **THEN** el directorio muestra coincidencias sin exponer acciones sobre otra persona hasta que se elija una ficha
- **AND** limpiar el filtro recupera la ficha anterior, mientras que seleccionar una coincidencia actualiza la URL y el foco

### Requirement: Regreso al listado

Los registros de Continuidad, Cambios y Privacidad SHALL conservar la página tras guardar en un detalle.

#### Scenario: Página de origen

- **WHEN** se guarda desde el mismo módulo y registro con una página válida
- **THEN** la redirección local conserva esa página y descarta parámetros ajenos

#### Scenario: Contexto ajeno

- **WHEN** cambia el origen, la ruta o el registro, o la página es inválida
- **THEN** se usa el destino local del registro guardado sin copiar la página

#### Scenario: Página vacía

- **WHEN** se solicita una página posterior sin resultados
- **THEN** se ofrece volver al inicio del listado sin sugerir crear el primer registro

### Requirement: Solicitud de privacidad

El tratamiento SHALL llevar a la solicitud específica que la política permite consultar.

#### Scenario: Consulta o guardado

- **WHEN** se sigue un enlace con expediente autorizado, se registra una solicitud o se responde
- **THEN** la solicitud queda identificada y enfocada dentro del tratamiento

#### Scenario: Acceso restringido

- **WHEN** se apunta a una solicitud sin acceso
- **THEN** el servidor mantiene la denegación sin revelar detalles
