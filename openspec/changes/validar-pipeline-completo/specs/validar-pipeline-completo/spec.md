# Spec Delta

## Purpose

Garantizar que cada entrega verificada incluya los controles de historial, las pruebas completas y las comprobaciones operativas en instalaciones temporales.

## ADDED Requirements

### Requirement: Escaneo estricto y reproducible
El pipeline SHALL escanear todo el historial y admitir exclusivamente huellas exactas de hallazgos verificados sin secretos reales.

#### Scenario: Reconoce un dato de prueba y una suma de verificación
- **WHEN** se escanea el historial completo con Gitleaks
- **THEN** las dos líneas verificadas dejan de interrumpir la ejecución y un hallazgo nuevo de la misma regla sigue provocando un fallo

### Requirement: Pruebas completas de entrega
La integración SHALL ejecutar análisis estático, formato, integridad de fuente, Pest, tipos, Vitest, conector, compilación, Playwright, accesibilidad, modos del SGSI, ejemplos de UX, carga, recuperación, auditorías de dependencias y escaneo de imágenes.

#### Scenario: Ejecución de cada rama
- **WHEN** se publica una revisión de dev o main
- **THEN** todas las comprobaciones se ejecutan para el commit publicado y los fallos se propagan sin omitir pruebas para obtener un resultado favorable

#### Scenario: Configuración global de prueba
- **WHEN** se ejecutan los escenarios que modifican el SGSI o dependen de ejemplos precargados
- **THEN** cada conjunto trabaja en una instalación temporal separada de la base habitual con un trabajador y se retiran sus recursos al terminar

### Requirement: Etiquetas visibles y accesibles en las matrices
El panel SHALL incluir el texto visible de cada celda en su nombre accesible, con las coordenadas, cantidad y nivel de riesgo.

#### Scenario: Revisión con datos de ejemplo
- **WHEN** una persona consulta una matriz de riesgos del panel en escritorio o móvil
- **THEN** la inicial del nivel y la cifra visible se pueden identificar por voz, incluso cuando la celda está vacía, y la auditoría de accesibilidad comprueba la coincidencia

### Requirement: Dependencias respaldadas por auditorías
Las revisiones publicadas SHALL satisfacer las auditorías configuradas sin desactivar avisos, conservando las restricciones del proyecto.

#### Scenario: Revisión de los archivos de bloqueo
- **WHEN** la auditoría de Composer detecta dependencias afectadas por avisos
- **THEN** se actualizan las versiones bloqueadas necesarias, se verifica una instalación reproducible y se repiten las pruebas y auditorías sin excepciones nuevas de dependencias

### Requirement: Verificación web en paralelo
El servidor de pruebas SHALL atender las solicitudes simultáneas de los tres trabajadores de Playwright sin que una solicitud bloquee al resto.

#### Scenario: Guardado simultáneo de perfil y ficha
- **WHEN** se guardan una ficha y el nombre de un perfil durante las verificaciones de permisos
- **THEN** se verifican el encabezado, la URL de la ficha y el aviso de éxito del perfil en escritorio y móvil sin omitir aserciones ni reintentar pruebas fallidas

#### Scenario: Inicios de sesión y bitácora en paralelo
- **WHEN** tres trabajadores verifican perfiles y escrituras a la vez
- **THEN** cada parte de Playwright usa un servidor, PostgreSQL y credenciales independientes, las tres partes cubren la suite completa sin reintentos y el fallo de cualquier parte se propaga al pipeline

#### Scenario: Apertura de obligaciones en una base nueva
- **WHEN** el navegador recibe una obligación sintética y su referencia visible en la matriz legal
- **THEN** abre el detalle autorizado y descarta el identificador ausente aunque ninguna prueba anterior haya creado controles

### Requirement: Contraste del formulario de vigencia documental
La prueba de vigencia documental SHALL comprobar el contraste del diálogo una vez aplicado el tema oscuro y terminadas las transiciones de color.

#### Scenario: El tema cambia con el formulario abierto
- **WHEN** se configura la distribución de lectura y se pasa de tema claro a oscuro
- **THEN** la auditoría comprueba el diálogo en escritorio y móvil con el tema oscuro aplicado, sin omitir reglas de contraste ni introducir pausas de duración fija

### Requirement: Compatibilidad de las actualizaciones de Dependabot
La integración SHALL conservar los requisitos de producción y desarrollo y comprobar las versiones combinadas de los paquetes antes de publicar.

#### Scenario: Varias propuestas actualizan el mismo paquete
- **WHEN** dos propuestas cambian las mismas dependencias de Composer
- **THEN** se conserva la versión compatible más reciente de las propuestas aceptadas, se comprueban los archivos de bloqueo y se instalan las herramientas de prueba sin ignorar los requisitos de plataforma

#### Scenario: Cambio de la biblioteca de comparación
- **WHEN** se actualiza la biblioteca que compara versiones de un documento
- **THEN** la comparación conserva las líneas, las sustituciones y la distinción entre versiones idénticas y una comparación que excede el límite

#### Scenario: Primer acceso siguiendo la documentación pública
- **WHEN** se consulta el README
- **THEN** la portada presenta la gestión de riesgos, los controles y las evidencias. Los pasos de configuración explican cómo registrar una empresa o gestionar varias como grupo. La guía incluye los comandos de arranque, prueba y recuperación disponibles en la revisión

#### Scenario: Consulta de una guía desde el README
- **WHEN** se recorre la documentación local enlazada desde el README
- **THEN** los enlaces apuntan a archivos, imágenes y secciones existentes en la misma revisión. Las guías diferencian la configuración inicial de los datos de ejemplo y el manual HTML incorpora los cambios de los capítulos.
