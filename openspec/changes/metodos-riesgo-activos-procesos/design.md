# Design

## Context

El inventario ya distingue procesos y activos. Los controles y las decisiones comparten permisos y fechas con los escenarios. Un escenario conserva su método para que la comparación sea interpretable.

## Goals / Non-Goals

Facilitar el análisis por activo o por proceso con métodos iniciales y resultados reproducibles. Se mantienen el flujo simple, el responsable por cargo y la revisión humana de los tratamientos. Quedan fuera el cambio de método sobre un histórico, el establecimiento del apetito del grupo y las aceptaciones automáticas.

## Decisions

- Alta con `method` igual a `simple` por defecto, `asset` o `process`. Un activo o un proceso por escenario. El servidor decide el método desde el registro y guarda `factors` como instantánea y `baseline_id` para la evaluación inherente de origen en las derivadas. Se preservan `score`, `scale`, `likelihood` e `impact` para la lectura. Redondear el resultado a dos decimales, sin truncar factores. Las entradas de la interfaz son enteras.
- Activo, escala 4 y máximo 80. Los factores son `confidentiality`, `integrity`, `availability`, `threat` y `vulnerability`. Las derivadas envían solo los últimos dos y el identificador de base. Los ejes son amenaza y vulnerabilidad. Las bandas empiezan en 1, más de 4, más de 18 y más de 48 (bajo, medio, alto y crítico).
- Proceso, escala 5 y máximo 25. El inherente requiere `exposure`, `frequent`, `participation`, `incidents` como 0 o 1 e `severity`. Las derivadas envían la referencia y `control_type` (none, specific, general). Sin controles se usa none y multiplicador 1. Con controles se evalúa el conjunto de 1 a 5 en `application`, `monitoring`, `responsibility`, `prevention` y `documentation`. Se redondea el promedio al entero más próximo. Para específico los factores por grado son 1, 0,8, 0,6, 0,4 y 0,2. Para genérico son 1, 0,95, 0,90, 0,85 y 0,80. Las bandas empiezan en 0, 3, 5, 10 y 15 (bajo, moderado, alto, crítico y extremo). El límite compartido pertenece a la banda superior.
- La matriz muestra la fase y los factores de referencia. Si hay bases distintas, indicar el cálculo de cada referencia junto al puntaje. El detalle permite previsualizar el cálculo. Las bandas no definen el umbral de aceptación. Mantener a la vista el plan de tratamiento y la consulta de evaluaciones.

## Risks / Trade-offs

Los niveles de impacto y los umbrales son orientativos. Queda abierta la parametrización de métodos por grupo. Evitar comparar escalas distintas como valores absolutos. Una corrección crea una nueva evaluación. Nunca se actualizan retroactivamente cálculos anteriores.

## Migration Plan

Migración aditiva para el método, origen del escenario, factores y referencia. Ampliar la precisión de los puntajes sin alterar los valores existentes. Una reversión que pierda evaluaciones de los métodos guiados debe detenerse antes de descartar datos.
