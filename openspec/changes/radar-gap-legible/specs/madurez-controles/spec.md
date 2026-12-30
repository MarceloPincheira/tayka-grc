## ADDED Requirements

### Requirement: Comparación legible de madurez por control

El Panel ejecutivo y la pestaña Madurez SHALL permitir seleccionar entre cinco y diez controles evaluados visibles para el radar, mostrar sus códigos en una escala de 0 a 5 y mostrar por control un tooltip con sus valores y su brecha. La selección del radar SHALL conservar los totales y el detalle del alcance filtrado.

#### Scenario: Vista inicial con muchos controles
- **WHEN** existen más de seis controles evaluados visibles
- **THEN** el radar muestra los seis de mayor brecha media respecto al objetivo, identificados por código

#### Scenario: Selección manual
- **WHEN** se cambia la selección buscando por código o nombre
- **THEN** el gráfico y sus valores reflejan la selección, que se puede restablecer a las mayores brechas

#### Scenario: Límites de la selección
- **WHEN** hay al menos cinco controles evaluados visibles
- **THEN** se puede aplicar una selección de cinco a diez controles disponibles y no se admiten cuatro ni once

#### Scenario: Controles con varios alcances
- **WHEN** un control aparece en más de un alcance evaluado
- **THEN** el radar muestra un eje por control con los promedios de los alcances evaluados, indica su cantidad y deja ausentes las proyecciones sin datos

#### Scenario: Consulta de valores en el radar
- **WHEN** se señala un punto o el código de un control con el puntero, se toca el elemento o se enfoca el código desde el teclado
- **THEN** aparece el nombre del control, los niveles actual, proyectado y objetivo, la brecha y la cantidad de alcances evaluados
- **AND** las cifras pueden consultarse sin desplegar otra tabla

#### Scenario: Menos de cinco controles visibles
- **WHEN** el alcance tiene menos de cinco controles evaluados
- **THEN** se avisa cuántos controles se necesitan y los valores siguen disponibles en el detalle de Madurez

### Requirement: Persistencia de la selección del radar

El radar SHALL recuperar la selección personalizada al recargar la página, guardada por cuenta y por vista en el navegador.

#### Scenario: Recarga tras ajustar la selección
- **WHEN** la persona selecciona controles en Madurez o en el Panel ejecutivo y recarga la página
- **THEN** se muestran los controles elegidos que siguen visibles para su alcance
- **AND** si quedan menos de cinco controles elegidos visibles, se usa la selección inicial hasta que vuelvan a estar disponibles

#### Scenario: Regreso a las mayores brechas
- **WHEN** la persona vuelve a las mayores brechas y recarga la página
- **THEN** se aplica la selección por defecto y la otra vista conserva su configuración
