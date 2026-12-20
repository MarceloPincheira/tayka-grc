# Spec Delta

## Purpose

Gestionar cuestionarios y entregas autorizadas a terceros preservando versiones, compromisos y decisiones humanas.

## ADDED Requirements

### Requirement: Cuestionarios y respuestas
El sistema SHALL distinguir solicitudes recibidas de solicitudes a terceros, comparar preguntas con versiones anteriores y recuperar respuestas iguales como borradores revisables.

#### Scenario: Cuestionario repetido
- **WHEN** se recibe una nueva versión de un cuestionario
- **THEN** se identifican preguntas nuevas, modificadas e iguales y se ofrece la respuesta anterior de las iguales como borrador.

### Requirement: Biblioteca de respuestas
El sistema SHALL sugerir respuestas aprobadas para el alcance apropiado y conservar sus vínculos con controles, políticas y evidencias.

#### Scenario: Respaldo caducado
- **WHEN** cambia o vence el respaldo de una respuesta aprobada
- **THEN** la respuesta queda pendiente de revalidación y se avisa al responsable.

### Requirement: Revisión coordinada
El sistema SHALL distribuir preguntas y plazos a las áreas, señalar discrepancias de datos comparables del mismo alcance y período y permitir la revisión del conjunto por el oficial.

#### Scenario: Discrepancia
- **WHEN** dos respuestas comparables discrepan para el mismo alcance y período
- **THEN** se señala la discrepancia para que el oficial la aclare antes de la entrega.

### Requirement: Preparación y confirmación de entrega
El sistema SHALL preparar paquetes según el perfil autorizado del destinatario, que define campos, exclusiones y filtros, con índice por requisito y copias que permitan ocultar datos sensibles sin modificar originales.

#### Scenario: Generación del paquete
- **WHEN** se genera o descarga un ZIP para un destinatario
- **THEN** la entrega sigue pendiente hasta que el área confirme el envío por su canal habitual, registrando destinatario, versiones, autorización y fecha.

### Requirement: Seguimiento por destinatario
El sistema SHALL conservar las versiones y fechas comprometidas por destinatario y alertar al oficial cuando cambie o se invalide un documento compartido.

#### Scenario: Repetición de una entrega
- **WHEN** se prepara un borrador desde la última entrega
- **THEN** se identifican documentos vigentes, nuevas versiones y evidencias que deben actualizarse.

#### Scenario: Versión compartida invalidada
- **WHEN** se invalida una versión previamente entregada
- **THEN** el oficial recibe un aviso y puede identificar a los destinatarios que la recibieron.

### Requirement: Compromisos y acciones
El sistema SHALL permitir vincular una respuesta a una acción existente o crear una nueva, conservando fechas comprometidas por tercero independientes del plazo interno.

#### Scenario: Acción desde una respuesta
- **WHEN** una respuesta requiere un nuevo compromiso
- **THEN** se puede crear una acción vinculada a la respuesta y registrar separadamente la fecha comprometida con el destinatario.

### Requirement: Sin acceso implícito de terceros
El sistema SHALL denegar acceso por la sola condición de cliente, proveedor o consultor de preparación; el auditor de certificación requiere autorización individual.

#### Scenario: Consultor de preparación
- **WHEN** una organización contrata a un consultor para preparar una auditoría
- **THEN** esa relación no crea una cuenta ni un enlace de acceso al GRC.
