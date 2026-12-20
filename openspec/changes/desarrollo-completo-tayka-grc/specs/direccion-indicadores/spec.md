# Spec Delta

## Purpose

Ofrecer a dirección indicadores configurables y trazables de riesgos, cumplimiento, madurez y compromisos.

## ADDED Requirements

### Requirement: Panel ejecutivo configurable
El sistema SHALL ofrecer filtros por empresa, país, alcance y período y permitir abrir los registros que sustentan cada indicador dentro del acceso autorizado.

#### Scenario: Acceso al detalle
- **WHEN** una persona abre un indicador del panel
- **THEN** puede consultar únicamente los registros de respaldo que está autorizada a ver.

### Requirement: Información para dirección
El sistema SHALL mostrar riesgos críticos, controles pendientes, incidentes, hallazgos, cobertura, verificación, avance de planes y evolución del cumplimiento y madurez.

#### Scenario: Decisiones y acciones de un riesgo
- **WHEN** una persona autorizada consulta un riesgo desde el panel
- **THEN** puede consultar la decisión del comité y sus acciones abiertas dentro de su alcance permitido.

#### Scenario: Evidencia vencida
- **WHEN** falta respaldo vigente de un control
- **THEN** se muestra la verificación pendiente y la última evaluación residual con su fecha, sin alterar el indicador de implementación.

#### Scenario: Cobertura por filial y grupo
- **WHEN** se consulta cobertura de cuatro filiales implementadas de cinco aplicables
- **THEN** se muestra 80 % para el grupo y el desglose por filial dentro de los permisos concedidos, independientemente del filtro de presentación.

### Requirement: Indicadores y compromisos
El sistema SHALL permitir configurar por empresa indicadores de desempeño y riesgo, objetivos y resultados clave, con umbrales y semáforos opcionales.

#### Scenario: Compromiso externo vencido
- **WHEN** se reprograme el trabajo interno asociado a un compromiso con un tercero
- **THEN** el panel conserva visible la fecha acordada con el tercero y su estado.
