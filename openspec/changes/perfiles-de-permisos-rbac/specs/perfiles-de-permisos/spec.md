## Purpose

Permitir que el OSI defina y mantenga perfiles reutilizables sin delegar facultades institucionales ni alterar accesos vigentes al editar el catálogo.

## ADDED Requirements

### Requirement: Catálogo común y perfiles protegidos
El sistema SHALL ofrecer los seis perfiles iniciales P01 a P06 de la matriz, distinguirlos de los personalizados y proteger los roles de arranque, técnico, oficial y comité. Una instalación o actualización del catálogo SHALL conservar las asignaciones y perfiles personalizados.

#### Scenario: Instalación y actualización
- **WHEN** se instala dos veces la misma edición del catálogo
- **THEN** aparecen una sola vez OSI, Dirección, Responsable de controles, Gestor de riesgos, Responsable de acciones y Auditor
- **AND** se preservan perfiles propios y concesiones, sin altas de personas, roles duplicados ni nuevas asignaciones

#### Scenario: OSI visible desde el primer ingreso
- **WHEN** una cuenta habilitada con el rol protegido `oficial` abre Mis accesos o el catálogo
- **THEN** ve P01 · OSI como perfil de sistema, de alcance global y con la procedencia de su rol
- **AND** la gestión de controles, evidencias, riesgos, acciones y auditorías está disponible sin sumar otras plantillas, sujeta a las políticas del dominio

#### Scenario: Perfiles de sistema y delegación
- **WHEN** el OSI elige cómo conceder acceso desde el catálogo
- **THEN** P01 abre el trámite protegido del rol, P02 a P05 permiten asignar o duplicar y P06 exige seleccionar una auditoría y un período
- **AND** ni P01 ni P06 admiten editar, retirar del catálogo, duplicar o ampliar sus permisos desde el editor

#### Scenario: Correspondencia con la matriz aprobada
- **WHEN** se comprueba el catálogo de la primera edición contra la matriz CSV del cambio
- **THEN** los códigos y requisitos coinciden y cada perfil incluye exactamente las operaciones marcadas en su columna, distinguiendo el rol protegido, las plantillas y el acceso de auditor
- **AND** una nueva operación requiere revisión expresa y los perfiles personalizados nunca admiten operaciones reservadas o contextuales

#### Scenario: Intento de copiar autoridad
- **WHEN** se intenta editar un rol protegido, duplicarlo como perfil funcional, usar un nombre reservado como OSI, oficial o Auditor o introducir facultades reservadas
- **THEN** se rechaza la operación y se registra el intento sin cambiar el catálogo

### Requirement: Creación y copia
El sistema SHALL permitir exclusivamente al OSI habilitado crear un borrador vacío o duplicar una versión funcional, con nombre único en el grupo, descripción, permisos explícitos y alcances compatibles. Solo el OSI SHALL consultar el catálogo administrativo, editar, comparar, publicar o retirar versiones.

#### Scenario: Perfil nuevo desde la interfaz
- **WHEN** el OSI elige Nuevo perfil, indica nombre y finalidad, selecciona consultar y presentar evidencias y guarda
- **THEN** el perfil queda en borrador, sin asignaciones ni efecto sobre las cuentas y fuera del selector de perfiles concedibles
- **AND** cuando el OSI publica la versión válida, esta aparece en las solicitudes de acceso

#### Scenario: Copia independiente
- **WHEN** se duplica una plantilla de P02 a P05 o una versión personalizada publicada
- **THEN** se copian los permisos configurables en un borrador con otra identidad, sin copiar personas, fechas, aprobaciones, historial ni alcances concedidos

#### Scenario: Validaciones compartidas
- **WHEN** se intenta publicar con nombre duplicado tras normalización, lista vacía, permiso desconocido, requisito faltante o ámbitos incompatibles
- **THEN** se indica qué corregir y la versión sigue sin estar disponible para nuevas concesiones

#### Scenario: Permisos de administración
- **WHEN** un técnico, integrante del comité, suplente u otra cuenta sin el rol de OSI intenta acceder al catálogo, simular, crear, copiar, editar, publicar o retirar un perfil
- **THEN** la operación se deniega, incluso con una petición directa, y la cuenta ordinaria solo puede consultar sus propios accesos

### Requirement: Versiones y retiro
El sistema SHALL mantener las versiones publicadas inmutables, identificar cuentas y solicitudes afectadas antes del cambio y distinguir el retiro de una versión del catálogo de la revocación efectiva de acceso.

#### Scenario: Publicar una ampliación o reducción
- **WHEN** se publica otra versión que añade o quita operaciones
- **THEN** se muestra la diferencia y las cuentas afectadas conservan su versión aprobada hasta que se autorice el reemplazo o se retire su concesión
- **AND** la versión anterior queda cerrada para nuevas altas y las solicitudes pendientes quedan para revisión, sin migración automática

#### Scenario: Retirar un perfil
- **WHEN** el OSI retira un perfil personalizado
- **THEN** deja de poder solicitarse, se muestran asignaciones vigentes y programadas pendientes de resolver y se conserva la historia
- **AND** es posible iniciar la revocación o sustitución de esas asignaciones con sus aprobaciones correspondientes

#### Scenario: Edición concurrente
- **WHEN** dos sesiones autorizadas intentan sobrescribir el mismo borrador partiendo de la misma revisión
- **THEN** la segunda recibe un aviso de conflicto y puede comparar los cambios sin perder su edición
