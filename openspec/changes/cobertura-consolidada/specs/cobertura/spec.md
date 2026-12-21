## ADDED Requirements

### Requirement: Cobertura consolidada y detalle progresivo
La interfaz SHALL mostrar una fila por control con el estado corporativo y permitir consultar el detalle por empresa sin crear una columna por sociedad.

#### Scenario: Varias sociedades
- **WHEN** existen controles con varias empresas en el alcance
- **THEN** el usuario ve un resumen consolidado que no crece horizontalmente por empresa
- **AND** puede desplegar el detalle autorizado y abrir cada servicio para consultar su ficha

#### Scenario: Cumplimiento incompleto
- **WHEN** al menos una empresa aplicable no tiene un control implementado o verificado
- **THEN** el estado consolidado distingue la implementación de la verificación y no presenta el control como verificado
- **AND** no considera los registros ocultos como cumplidos ni modifica los permisos existentes

#### Scenario: Empresa única o grupo
- **WHEN** hay un grupo declarado o una sola empresa
- **THEN** la interfaz identifica el alcance con el nombre correspondiente cuando esté disponible
- **AND** mantiene el detalle y filtros para la empresa autorizada

#### Scenario: Navegación accesible
- **WHEN** se usa teclado o tema oscuro
- **THEN** se puede desplegar y acceder a la ficha conservando etiquetas, foco y contraste.

### Requirement: Ficha consolidada del control
La interfaz SHALL abrir primero una ficha del grupo que muestre el estado conjunto y reúna el detalle de sociedades bajo demanda.

#### Scenario: Información repetida
- **WHEN** varias sociedades comparten un control
- **THEN** el usuario consulta una sola ficha consolidada con la cobertura y la verificación del grupo
- **AND** puede abrir las evaluaciones y respaldos específicos de cada alcance sin atribuir una evaluación individual a todo el grupo

### Requirement: Detalle progresivo en el resumen ejecutivo
El resumen SHALL presentar primero el estado consolidado y permitir consultar la historia de cada alcance de forma independiente.

#### Scenario: Controles con varias empresas
- **WHEN** el usuario despliega un control desde el resumen
- **THEN** ve el estado de sus alcances y puede desplegar cada historial cuando lo necesite
- **AND** conserva acceso al control completo y sus permisos vigentes

### Requirement: Evaluaciones de madurez agrupadas por control
La tabla de madurez SHALL agrupar los alcances de un mismo control y conservar disponibles sus resultados individuales.

#### Scenario: Evaluaciones por sociedad
- **WHEN** varias sociedades evalúan el mismo control
- **THEN** el usuario encuentra una sola sección por control y puede desplegar sus evaluaciones por alcance
- **AND** los resultados y los promedios conservan su cálculo por evaluación, sin inferir datos de sociedades ocultas

#### Scenario: Detalle del radar ejecutivo
- **WHEN** el usuario consulta los valores del radar ejecutivo
- **THEN** las evaluaciones se agrupan bajo cada control y el detalle por alcance se despliega a petición
- **AND** la numeración y los promedios siguen correspondiendo a las evaluaciones originales
