## ADDED Requirements

### Requirement: Imágenes verificables
Tayka GRC SHALL mantener las imágenes de ejecución, compilación y navegador sin los avisos altos y críticos identificados, comprobar la integridad de la verificación y conservar los flujos de desarrollo.

#### Scenario: Construcción y control de paquetes
- **WHEN** se construyen las cinco imágenes y se cotejan sus paquetes con el catálogo actualizado
- **THEN** el control identifica imagen, plataforma y avisos altos y críticos por servicio, rechaza los avisos pendientes y falla si falta evidencia
- **AND** se incluyen tanto servicios de ejecución como herramientas de CI, sin ocultar dependencias.

#### Scenario: Compatibilidad
- **WHEN** se utilizan las imágenes actualizadas con los archivos de bloqueo del repositorio
- **THEN** se pueden instalar las dependencias, compilar la interfaz, iniciar Chromium y completar los recorridos con datos aislados.

#### Scenario: Mantener una fuente de versiones de JavaScript
- **WHEN** falta el archivo de bloqueo o se desincroniza de las dependencias declaradas
- **THEN** la instalación falla y no genera un archivo alternativo en el repositorio.
- **AND** las instalaciones correctas preservan package-lock.json y omiten los scripts de terceros durante la instalación.

### Requirement: Contratos de tipos legibles
Tayka GRC SHALL analizar app, routes, config, database y tests con Larastan de nivel 6 y mantener sus políticas, flujos y respuestas.

#### Scenario: Validación del cambio
- **WHEN** se analiza el árbol completo en el contenedor de Laravel
- **THEN** el nivel 6 finaliza sin errores y el hook y CI utilizan la misma configuración sin nuevas exclusiones, supresiones ni línea base
- **AND** las pruebas de regresión de los módulos y del navegador se mantienen en verde.
