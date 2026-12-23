## Context

Las evaluaciones mantienen una descripción histórica y los procedimientos ya disponen de medidas, aplicaciones y pruebas. La aplicación vincula cada medida a una decisión de control por empresa, servicio y período. La clave compuesta evita duplicados.

## Goals / Non-Goals

Ofrecer la gestión de medidas y la revisión de pruebas desde la ficha. Integrar CIS Benchmarks en Marcos y alcances. Preservar los textos de importación, las pruebas, la separación entre ejecución y revisión y los requisitos de madurez. Quedan fuera el borrado de vínculos y la creación automática de procedimientos a partir de texto libre.

## Decisions

- Al guardar la evaluación, registrar en el campo histórico existente los nombres de las medidas del alcance calculados en el servidor. Si no hay medidas, aceptar el texto de clientes anteriores o una cadena vacía. La interfaz muestra el estado vacío y conserva las referencias anteriores en el historial.
- Enlazar por POST /controles/medidas/{id}/vincular con decision_id validado. Bloquear el registro y comprobar permisos, aplicabilidad y vigencia en la transacción. Conservar los permisos de las operaciones preexistentes. La lista de candidatos es independiente del filtro de vista y se limita a medidas gestionables.
- Añadir linked_at opcional a control_measure_decisions. Un valor nulo identifica el vínculo original que mantiene la fecha de alta de la medida y sus reglas actuales. El nuevo vínculo respeta la fecha de corte en lecturas, pruebas y cálculo del siguiente vencimiento.
- Usar los diálogos de alta y ejecución existentes desde Implementación. Mostrar el resultado técnico separado de la decisión del revisor, también en móvil. Conservar el foco y proteger cambios sin guardar.
- Usar una escala compartida para los selectores de madurez y explicar el nivel elegido junto al campo. La última evaluación define los valores que usa la matriz. Reevaluar crea una entrada histórica y actualiza los valores vigentes. La ficha conserva la evaluación visible si falta respaldo para reevaluar.
- Agregar evidencia reutiliza los enlaces autorizados de Evidencias por solicitud o por decisión. Al abrir la creación desde una decisión se incluye el alcance de origen. La entrega sigue el circuito de revisión existente.

## Risks / Trade-offs

No se puede deducir del texto histórico el responsable o la frecuencia de una medida. Se conserva tal cual. Una edición del procedimiento antes de su primera prueba puede cambiar su nombre actual. El historial de evaluaciones conserva los nombres al guardar. La posible conversión manual asistida de descripciones históricas queda abierta.

## Verificación y seguridad

- Los recorridos de la ficha y de carga de evidencia reprodujeron primero la falta de las acciones Reevaluar madurez y Agregar evidencia. Después se validaron la edición en escritorio y móvil, el historial al reevaluar a partir del nivel cero, la matriz de niveles simple y detallada y las dos rutas de evidencia para el alcance. La creación, carga y aprobación conservan sus políticas y validaciones.

- La prueba de navegación falló primero porque el enlace anterior de Medidas seguía seleccionando su pestaña. Después pasaron seis recorridos de navegador, con cobertura de los enlaces anteriores en escritorio y móvil, la revisión por otra cuenta desde la ficha y el registro de un benchmark por activo. Pasaron también 16 pruebas de servidor de Medidas que incluyen autorizaciones y 368 pruebas de interfaz. Se conservaron las comprobaciones de acceso y segregación de funciones del servidor, vinculadas a OWASP A01 y CIS 6.

- Se validó el cambio antes de escribir pruebas. En Pest los casos nuevos detectaron que se exigía el texto de medida, faltaban los candidatos y la ruta de vinculación daba 404. Tras implementar pasaron los cinco casos nuevos. En Vitest fallaron la preparación y comparación de la evaluación y los casos de selección y presentación. En Playwright se reprodujeron el campo de texto anterior y la ausencia del alta contextual.
- El recorrido integral cubrió alta, evaluación, prueba y vínculo entre servicios. Al probar el segundo alcance como primer gesto se reprodujo una pérdida de selección. Se añadió la regresión y se comprobó la corrección en navegador. Pasaron los 15 recorridos de medidas y controles, con repetición de los cinco afectados por el ajuste. La suite general de servidor pasó con 784 casos y se repitieron 81 casos de Cumplimiento tras el ajuste del bloqueo.
- Para OWASP Top 10 A01 y CIS Controls 6 se probaron denegaciones por permiso, fecha, ámbito, revisión independiente y visibilidad de datos. Para MITRE ATT&CK T1078 se verificaron los límites de una cuenta autenticada sin autoridad para otras aplicaciones y la trazabilidad del vínculo. Evidencia en tests/Feature/Compliance/ControlMeasuresTest.php y ComplianceTest.php, tests/frontend/controlMeasures.test.ts y assessment.test.ts, y tests/browser/ciclo-cumplimiento.spec.ts. No se simularon accesos hostiles reales ni carreras concurrentes bajo carga.
