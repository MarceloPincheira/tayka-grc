# Spec Delta

## Purpose

Gestionar versiones documentales y evidencias, su revisión y la distribución de políticas con trazabilidad histórica.

## ADDED Requirements

### Requirement: Ciclo de vida documental
El sistema SHALL gestionar borrador, revisión, aprobación, publicación, vigencia y obsolescencia, aplicando aprobaciones según el tipo de documento.

#### Scenario: Nueva versión
- **WHEN** se corrige un documento que respaldó una evaluación anterior
- **THEN** se crea una nueva versión y se conserva el vínculo de la evaluación con la versión anterior.

### Requirement: Solicitudes y revisión individual
El sistema SHALL permitir solicitudes individuales o agrupadas por responsable y periódicas, conservando plazos, estados y correcciones por período y evidencia.

#### Scenario: Revisión parcial
- **WHEN** se revisan diez evidencias y se observan dos
- **THEN** las otras ocho conservan su aprobación y el responsable recibe las observaciones de las dos pendientes.

### Requirement: Segregación configurable
El sistema SHALL exigir por defecto un aprobador distinto de quien presenta una evidencia o solicita una prórroga, incluso en suplencia; la regla SHALL ser configurable por empresa.

#### Scenario: Solicitante suplente
- **WHEN** está vigente la regla predeterminada y un suplente presenta una evidencia
- **THEN** ese suplente no puede aprobarla.

#### Scenario: Prórroga solicitada por suplente
- **WHEN** está vigente la regla predeterminada y un suplente solicita una prórroga
- **THEN** ese suplente no puede aprobar su propia solicitud.

### Requirement: Plazos y prórrogas
El sistema SHALL conservar el plazo original y el atraso ante una promesa de entrega; solo una prórroga aprobada SHALL modificar el plazo, registrando motivo, decisión y autor.

#### Scenario: Promesa sin prórroga
- **WHEN** el responsable promete una entrega posterior sin obtener prórroga
- **THEN** el plazo original y el cómputo del atraso se mantienen.

#### Scenario: Decisor de prórroga
- **WHEN** se solicita una prórroga
- **THEN** decide el oficial por defecto, salvo que se configure otro rol para la empresa o alcance, respetando la segregación aplicable.

#### Scenario: Aviso de atraso
- **WHEN** vence una solicitud
- **THEN** se avisa al oficial, quien registra sus gestiones y decide si escala, sin notificación automática a la jefatura.

### Requirement: Publicación y lectura de políticas
El sistema SHALL avisar inmediatamente al aprobar una versión a cada usuario con acceso y exigir por defecto una confirmación por versión; el oficial define destinatarios por empresa, área o cargo y plazo, y puede desactivar la confirmación de una versión sin suprimir el aviso.

#### Scenario: Aviso a usuario sin obligación de lectura
- **WHEN** se aprueba una versión y un usuario con acceso no pertenece al grupo obligado a confirmar lectura
- **THEN** recibe igualmente el aviso de actualización.

#### Scenario: Política con vigencia futura
- **WHEN** una política se aprueba antes de su publicación o vigencia
- **THEN** se envía el aviso al aprobar y el plazo individual empieza solo cuando la versión está publicada, vigente y disponible para ese destinatario.

#### Scenario: Acceso posterior a la vigencia
- **WHEN** un destinatario obtiene acceso después del inicio de vigencia
- **THEN** su plazo de lectura comienza cuando la versión queda disponible para él.

#### Scenario: Versión nueva aún no vigente
- **WHEN** se aprueba una nueva versión cuya vigencia comienza en el futuro
- **THEN** los lectores mantienen acceso a la última versión publicada y vigente hasta que la nueva entre en vigor.

#### Scenario: Consulta ordinaria de políticas
- **WHEN** una persona autorizada consulta una política para leerla
- **THEN** se presenta únicamente la última versión publicada y vigente, sin perjuicio del historial restringido para auditoría.

### Requirement: Historial de lecturas
El sistema SHALL registrar persona, versión y fecha de cada confirmación, admitir constancias externas para personas sin cuenta y restringir el historial a usuarios autorizados.

#### Scenario: Lectura sin cuenta
- **WHEN** se registra una constancia externa válida
- **THEN** queda asociada a la persona y a la versión correspondiente para consulta autorizada.
