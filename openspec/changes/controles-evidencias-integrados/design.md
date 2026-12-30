# Design

## Context

La matriz corporativa agrega todas las empresas aplicables, aunque el usuario solo vea parte del detalle. Las solicitudes pertenecen a decisiones de aplicabilidad y conservan versiones, plazos, revisión y seguimiento. La ficha actual desvía a otra página para operarlas.

## Goals / Non-Goals

Permitir trabajar sobre el mismo registro desde Controles, Evidencias y Mi trabajo. Conservar la matriz de aplicabilidad, los módulos especializados, las reglas de autorización y los enlaces anteriores. Mantener Medidas como vista transversal de gestión y presentar la implementación dentro de cada ficha.

## Decisions

- Conservar la ruta histórica de cobertura. Mostrar cada control con su avance de grupo y verificación independiente. Los responsables, la primera revisión y los recuentos se limitan al detalle visible, con leyenda para vistas parciales. Para varias empresas o servicios ofrecer comparación y selección. Un único alcance visible se abre directamente desde Estado de controles.
- Contar una vez cada solicitud visible cuyo período ya empezó en la fecha consultada. El numerador cuenta las aprobadas con versión vigente vinculada en esa fecha. Las versiones adicionales y los respaldos reutilizados no crean obligaciones. Una fracción completa no garantiza continuidad de cobertura. Cuando falten solicitudes se explicita ese estado.
- Reutilizar las consultas y formularios de solicitud, programación, entrega y revisión. Limitar la información operativa a decisiones visibles. Los enlaces a una ficha usan /controles?tab=cobertura&decision_id=N y seleccionan únicamente entre los registros recibidos. El destino de Mi trabajo mantiene /evidencias?request_id=N.
- Conservar el acceso a documentos según autorización y resumir los riesgos realmente vinculados por empresa y control. Mantener acciones de comité, madurez y evaluación donde corresponda. Usar componentes de diseño existentes, estados con texto, navegación por teclado y diseño adaptable.

## Risks / Trade-offs

Los permisos de leer un control, pedir evidencia, decidir prórrogas y ver archivos difieren. Cada operación mantiene su validación en servidor. Evitar consultas repetidas por control y mostrar un aviso neutro para enlaces sin acceso. El indicador cuenta solicitudes registradas, pues el sistema carece de un catálogo adicional de requisitos por período. Queda abierta la definición futura de ese catálogo.

## Verificación y límites

Antes de implementar, las pruebas de aceptación detectaron la ausencia de recuentos, referencias de riesgo y destinos autorizados, así como el crecimiento de consultas al pasar de una a tres solicitudes. Las pruebas de interfaz reprodujeron la falta de filtros, la prioridad incorrecta y los enlaces sin aviso. Se añadió un segundo ciclo para proteger el borrador y mantener seleccionado el alcance de origen al solicitar para varios controles.

- `tests/Feature/Compliance/ComplianceTest.php` comprueba el recuento al corregir, reutilizar y vencer, la consulta histórica y el número constante de consultas al aumentar el lote.
- `tests/frontend/control-status.test.ts` y `tests/frontend/evidence-review.test.ts` comprueban los estados, los filtros, la vigencia y las selecciones de alcance.
- `tests/browser/ciclo-cumplimiento.spec.ts` recorre la entrega en Mi trabajo, la observación y la aprobación de la corrección en la ficha con dos cuentas. Los recorridos de escritorio y móvil comprueban filtros, teclado, retorno de foco y cierre de formularios. Las pruebas anteriores adaptadas a la nueva navegación son regresiones.

Pasaron 779 pruebas de servidor, 351 de interfaz, 15 del conector local y 43 recorridos de navegador seleccionados (39 funcionales y 4 de experiencia de uso). Tras fijar el alcance de origen se repitieron correctamente 19 de esos recorridos. En la ficha, al seleccionar dos alcances, el formulario envió una vez cada identificador. En Seguimiento se pudo desmarcar cualquiera de los dos.

## Seguridad

| Referencia | Alcance y evidencia |
|---|---|
| OWASP Top 10 A01 | Las pruebas de cumplimiento deniegan la ficha a una cuenta que solo puede entregar evidencia. Un decisor de prórroga sin permiso de lectura recibe la solicitud pendiente sin sus archivos. El navegador comprueba el aviso neutro ante un destino inválido. |
| CIS Controls 6 | Se contrastan los permisos por registro y empresa en ambas vistas con la política del servidor. Se conserva la separación entre autor y revisor, incluida la denegación de autoaprobación. |
| MITRE ATT&CK T1078 | Como comprobación defensiva de los límites de una cuenta válida, se concede acceso temporal a un riesgo y se verifica que la referencia desaparezca al vencer el permiso. |

La validación cubre estas rutas con cuentas y datos sintéticos en entornos aislados. Quedan fuera la simulación de compromiso de cuentas, la revocación simultánea durante una descarga y la medición de carga con volúmenes de producción.
