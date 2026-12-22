## Purpose

Orientar a quien conecta su aplicación y distinguir las conexiones personales, los envíos de texto y la administración.

## ADDED Requirements

### Requirement: Conexiones personales y permisos administrativos

La vista SHALL diferenciar las conexiones activas del usuario y los límites que establece un administrador.

#### Scenario: Conexión ya autorizada

- **WHEN** se recibe una conexión activa
- **THEN** la persona identifica su aplicación, estado, servidor, caducidad y autorizaciones, sabe que puede volver a la aplicación y conserva la revocación con confirmación

#### Scenario: Consentimiento pendiente de canje

- **WHEN** el servidor indica que el conector todavía debe completar la conexión
- **THEN** se muestra «Esperando al conector», se orienta sobre el plazo de cinco minutos y cómo reintentar y se excluye esa instalación de los destinos para compartir

#### Scenario: Administración

- **WHEN** el servidor habilita la administración
- **THEN** la vista distingue los permisos máximos por cuenta y aplicación y explica que guardar reglas no conecta una aplicación
- **AND** solo muestra la administración a quienes la tienen habilitada

### Requirement: Entrega explícita de texto

El sistema SHALL separar el envío opcional de texto del uso normal de una conexión.

#### Scenario: Preparación

- **WHEN** hay alguna conexión habilitada para contenido
- **THEN** los controles de selección quedan inicialmente ocultos bajo una acción opcional y solo ofrecen conexiones compatibles
- **AND** se explica que revisar un fragmento no lo envía

#### Scenario: Identificador de origen

- **WHEN** cambia la fuente
- **THEN** se borra el identificador previo y la ayuda indica el registro correspondiente al archivo, versión, decisión, corte o respuesta
- **AND** la revisión requiere una conexión compatible y un identificador entero positivo

#### Scenario: Consentimiento

- **WHEN** la persona solicita revisar el texto
- **THEN** puede cancelar y solo autoriza el envío al indicar un fragmento exacto, confirmar el consentimiento y pulsar la acción de envío
- **AND** los envíos autorizados siguen visibles para su uso o cancelación

### Requirement: Estado del canje local

El servidor SHALL informar en cada conexión vigente del titular si el conector completó el canje del consentimiento, sin exponer material de autorización.

#### Scenario: Proyección de sesiones

- **WHEN** se consultan las conexiones de una cuenta
- **THEN** cada sesión muestra `connected` como valor booleano, falso mientras no exista el resumen del token y verdadero una vez emitido
- **AND** la lista excluye sesiones ajenas, revocadas o vencidas y omite códigos de autorización, verificadores, tokens y sus resúmenes
