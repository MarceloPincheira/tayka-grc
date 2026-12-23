## Purpose

Consultar, editar y tramitar documentos autorizados desde Biblioteca.

## ADDED Requirements

### Requirement: Biblioteca por tarea y permiso
La aplicación SHALL ofrecer la lectura, gestión y configuración de documentos desde Biblioteca según los permisos de la cuenta.

#### Scenario: Gestionar una versión
- **WHEN** una persona autorizada abre una versión desde Documentos
- **THEN** puede desplegar Aprobaciones e impacto dentro del modal para consultar votos, reglas, revisión periódica, distribución e impacto según sus permisos
- **AND** la edición y la decisión sobre la versión usan los flujos existentes de Documentos
- **AND** se eliminan de la interfaz la pestaña de Revisión documental, los comentarios sobre fragmentos, el borrador de trabajo duplicado y el espacio de fuentes y comparación

#### Scenario: Enlaces previos y avisos
- **WHEN** se abre un enlace anterior de Revisión documental con una versión
- **THEN** Biblioteca abre el modal de esa versión con Aprobaciones e impacto desplegado si el acceso está vigente
- **AND** los avisos nuevos usan el destino de Biblioteca y los enlaces sin versión abren su listado

#### Scenario: Permisos y datos
- **WHEN** una cuenta sin acceso a la revisión intenta consultar su configuración
- **THEN** el servidor deniega el acceso y las vistas de lectura no muestran la sección
- **AND** la consulta del modal devuelve solo datos de aprobación, programación, distribución e impacto autorizados, sin leer el contenido ni el borrador
- **AND** se preservan las anotaciones, borradores históricos, fuentes y archivos existentes

#### Scenario: Pantalla estrecha
- **WHEN** se abre el modal en un teléfono
- **THEN** Aprobaciones e impacto se usa sin desbordar el ancho del modal
