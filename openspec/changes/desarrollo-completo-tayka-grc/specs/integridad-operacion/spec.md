# Spec Delta

## Purpose

Proteger la integridad, trazabilidad y disponibilidad de registros, archivos y procesos de la instalación.

## ADDED Requirements

### Requirement: Bitácora transaccional
El sistema SHALL registrar actor, operación, objeto, fecha, resultado y cambios pertinentes de operaciones críticas junto con consultas sensibles, descargas, exportaciones y cambios de permisos.

#### Scenario: Falla de bitácora
- **WHEN** falla el registro de auditoría de una operación crítica
- **THEN** se revierte la operación y no queda confirmada sin su entrada de bitácora.

### Requirement: Versiones privadas y verificadas
El sistema SHALL conservar archivos en almacenamiento privado con identificador de objeto, versión, tamaño, tipo, huella SHA-256, autor y vigencia; solo las versiones confirmadas SHALL respaldar evaluaciones.

#### Scenario: Carga interrumpida
- **WHEN** la carga de un archivo no se verifica o no se confirma
- **THEN** no puede utilizarse como respaldo y queda disponible para conciliación.

#### Scenario: Comprobación de integridad y acceso
- **WHEN** se verifica o descarga una versión
- **THEN** se comprueba su integridad mediante la huella registrada y la descarga requiere autorización vigente; el contenido se protege en tránsito y en reposo.

#### Scenario: Descarga tras vencimiento
- **WHEN** un usuario solicita una exportación con permiso vigente pero intenta descargarla después del vencimiento
- **THEN** se vuelve a evaluar el acceso y se deniega la descarga.

### Requirement: Efectos y reintentos seguros
El sistema SHALL despachar avisos después de confirmar operaciones críticas y permitir reintentos sin duplicar sus efectos.

#### Scenario: Aviso fallido
- **WHEN** falla un aviso posterior a una aprobación confirmada
- **THEN** se puede reintentar el aviso sin repetir la aprobación ni la entrada transaccional correspondiente.

#### Scenario: Reintento de solicitudes periódicas
- **WHEN** se reejecuta una generación periódica ya completada
- **THEN** se conserva una sola tarea por período y responsable y sus resoluciones parciales.

#### Scenario: Reintento de aviso de vencimiento
- **WHEN** se reintenta el procesamiento de un vencimiento ya notificado
- **THEN** se conserva un único aviso para ese vencimiento y destinatario.

### Requirement: Conciliación de archivos
El sistema SHALL detectar cargas incompletas y objetos sin referencia para su conciliación sin confirmar automáticamente versiones incompletas.

#### Scenario: Objeto sin referencia
- **WHEN** existe un objeto privado sin una versión registrada que lo referencie
- **THEN** la conciliación lo identifica para su revisión sin tratarlo como evidencia confirmada.

### Requirement: Aislamiento de caché y trabajos
El sistema SHALL aislar los trabajos pendientes de la caché, preservar su persistencia y evitar su expulsión por presión de memoria.

#### Scenario: Vaciado de caché
- **WHEN** se vacía la caché
- **THEN** los trabajos pendientes permanecen disponibles y los registros y permisos no cambian.

### Requirement: Entorno contenerizado
El sistema SHALL poder levantar la aplicación y sus servicios de datos, caché, colas, workers y scheduler en contenedores coordinados, con almacenamiento persistente para los datos que lo requieren.

#### Scenario: Inicio del entorno
- **WHEN** se inicia una instalación configurada
- **THEN** los servicios contenerizados colaboran para servir la aplicación y procesar los trabajos programados y en cola.

### Requirement: Cierre de diálogos al pulsar el fondo
El sistema SHALL permitir cerrar el modal superior con un clic sobre el fondo exterior, conservando la cancelación mediante teclado y botón.

#### Scenario: Cancelar sin ejecutar la acción
- **WHEN** se pulsa y se suelta sobre el fondo del mismo diálogo
- **THEN** se aplica la misma cancelación que con Escape. Se respetan los avisos de cambios pendientes y las operaciones en curso, y al cerrar se recupera el foco sin confirmar acciones ni activar la página inferior.

#### Scenario: Interacción interior
- **WHEN** el clic está dentro del modal o el arrastre comienza o acaba dentro
- **THEN** la interacción no solicita el cierre por el fondo.

### Requirement: Navegación de escritorio compacta
El sistema SHALL permitir contraer y expandir el menú de escritorio sin cambiar de módulo, conservando la preferencia en el navegador.

#### Scenario: Recuperar espacio
- **WHEN** se contrae la barra
- **THEN** aumenta el espacio de trabajo y permanecen disponibles los enlaces autorizados con nombre accesible, indicador de selección, perfil y salida.
- **AND** la preferencia persiste al navegar y recargar. En ventanas estrechas se usa el menú completo sin cambiar la elección del escritorio.

### Requirement: Validación de la revisión en integración continua
El sistema SHALL validar el commit exacto del evento con el historial completo, conservando el formato de objetos Git del repositorio y las comprobaciones de la instalación local.

#### Scenario: Verificar la entrega en un runner Linux
- **WHEN** GitHub Actions recibe una revisión del repositorio SHA-256
- **THEN** la descarga permite comprobar el historial y reproducir el archivo del commit. El usuario que ejecuta la prueba de recuperación puede archivar y restaurar los objetos privados sin ampliar sus permisos de lectura.
- **AND** si falla la descarga antes de preparar Compose, la limpieza omite los servicios sin ocultar el error original.
