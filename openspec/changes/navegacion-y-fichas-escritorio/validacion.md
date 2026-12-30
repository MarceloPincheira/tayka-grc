# Verificación de navegación y fichas en escritorio

## Criterios y pruebas previas

Se definieron [los destinos](specs/navegacion-por-dominio/spec.md) y [la prioridad de las fichas](specs/fichas-de-trabajo/spec.md) antes de implementar. Las pruebas se ejecutaron en contenedores con datos sintéticos. Se conservaron las rutas de escritura y el esquema de datos.

| Problema reproducido | Comprobación |
| --- | --- |
| El menú inicial mezclaba clientes y contratos con activos. Una lectura individual no informaba qué tipos podía mostrar. | [Navegación](../../../tests/frontend/navigation.test.ts), [alcance de inventario](../../../tests/Feature/Workspace/InventoryAccessTest.php) y [recarga de destinos](../../../tests/browser/ciclo-destinos.spec.ts). |
| Al consultar el control se recorrían datos y edición en un mismo bloque. | [Prioridad de acciones](../../../tests/frontend/control-actions.test.ts) y [panel por secciones](../../../tests/browser/control-panel.spec.ts). Incluye nivel cero, ausencia de evaluación, lectura restringida y retorno a la lista filtrada. |
| Mientras se esperaba otra fecha se podía abrir la fila del corte anterior. El enlace de asignaciones descartaba cambios. | [Consulta demorada y salida del editor](../../../tests/browser/control-panel.spec.ts). Se controla la respuesta desde la prueba y se comprueba que el buscador sigue disponible. |
| Las asignaciones, los cargos y los permisos se buscaban en distintos lugares. | [Organización](../../../tests/frontend/organization-navigation.test.ts), [directorio y accesos](../../../tests/browser/audit-identity.spec.ts) y [vacante con empresa y cargo](../../../tests/browser/workspace.spec.ts). |
| Faltaba jerarquía entre estado, decisión, registro de nueva información e historial. | [Riesgos y ejecución](../../../tests/frontend/risk.test.ts), [evidencias y entregas](../../../tests/frontend/priorities.test.ts), [flujo de control y evidencia](../../../tests/browser/ciclo-cumplimiento.spec.ts) y [votación y acta](../../../tests/browser/ciclo-riesgo.spec.ts). |
| La búsqueda de tareas y el salto desde terceros requerían volver a localizar el registro. | [Atajos y empresa](../../../tests/browser/ciclo-trabajo.spec.ts) y [búsqueda de tareas](../../../tests/browser/ciclo-destinos.spec.ts). RACI se busca al inicio de palabra para evitar coincidencias con «Integraciones». |

## Alcance de seguridad

Se siguió la [matriz de validación del proyecto](../desarrollo-completo-tayka-grc/seguridad-validacion.md). Estas comprobaciones corresponden al cambio de navegación y consulta.

| Referencia | Evidencia local |
| --- | --- |
| OWASP A01 y A06, MITRE ATT&CK T1098, CIS Controls 5 y 6 | El menú deriva de las capacidades que entrega el servidor. [Inventario](../../../tests/Feature/Workspace/InventoryAccessTest.php) verifica el activo individual, la caducidad, la ausencia de indicadores y la denegación por URL. [Privilegios](../../../tests/Feature/Identity/PrivilegeTest.php) y [continuidad](../../../tests/Feature/Identity/ContinuityTest.php) comprueban asignaciones y permisos separados. |
| OWASP A07, MITRE ATT&CK T1078, CIS Controls 5 y 6 | [Autenticación](../../../tests/Feature/Identity/AuthenticationTest.php) y [cambio de segundo factor](../../../tests/Feature/Identity/ProfileMfaTest.php). El enlace a Seguridad abre la sección sin iniciar el cambio de credenciales. |
| OWASP A09 y CIS Control 8 | [Espacio de trabajo](../../../tests/Feature/Workspace/WorkspaceTest.php) comprueba el permiso de bitácora, los historiales por tipo e identificador y las búsquedas restringidas. |

La revisión no incluye operación en producción, evaluación independiente ni certificación. Queda pendiente la revisión con usuarios de cada perfil. La [revisión de navegación global](../revision-navegacion-global/verificacion.md#grupos-independientes-del-menú-lateral) documenta cómo se recuerdan los grupos desplegados en cada pestaña.

## Comprobaciones locales

- Pest en la base de pruebas, 343 casos y 9302 aserciones.
- Vitest, 137 casos en 16 archivos.
- Pint, Larastan, comprobación de tipos y compilación de producción.
- [Revisión visual](../../../tests/browser/ux-review.spec.ts) con `sh bin/review-ux`. Se verificaron 26 destinos del oficial más perfil y búsqueda. La galería local en `storage/framework/testing/ux-review/index.html` contiene 84 capturas con datos ficticios, 28 por resolución. Se comprobaron ancho y composición en Chromium a 1280 × 720 y 1440 × 900 y regresión a 390 × 844. Se ejecutó axe a 1280 × 720 y 390 × 844. Los archivos generados se mantienen fuera de Git.
- Ocho casos visuales pasaron, incluidos el resumen, el GAP, la matriz y las metodologías por activo y proceso. La revisión de precarga de madurez con datos de ejemplo se ejecuta únicamente en escritorio. La [prueba de interacción de la ficha](../../../tests/browser/control-panel.spec.ts) cubre ambos tamaños.
- Playwright con `WORKSPACE_A11Y=1`, `WORKSPACE_SNAPSHOTS=1` y dos procesos en la base de navegación aislada. En la ejecución general pasaron 138 de 139. El recorrido de contrato dependía del orden de los parámetros de la URL. Se sustituyó la comparación de cadena por la verificación de `tab` y `party` y se comprobó el valor realmente seleccionado. Al repetir [ambos recorridos de terceros](../../../tests/browser/ciclo-trabajo.spec.ts) pasaron proveedor → contrato y cliente → integración. Los 139 casos quedan cubiertos.
- La ejecución independiente de `sh bin/review-ux --flujos` pasó los 30 recorridos de escritorio, incluidos ambos recorridos de terceros. La segunda galería, en `storage/framework/testing/ux-flows/index.html`, enlaza 31 capturas. Se verificaron los archivos de imagen y las anclas de ambas galerías.
- Se validaron en modo estricto `desarrollo-completo-tayka-grc` y `navegacion-y-fichas-escritorio`. Las decisiones de interfaz se recogen en el [libro de estilo](../../../docs/sistema-diseno.md).

## Barra compacta con desplazamiento nativo

La [prueba de escritorio](../../../tests/browser/ciclo-navegacion.spec.ts) activa las barras que Chromium suele ocultar al ejecutar las pruebas. A 1920 × 969 reprodujo un desplazamiento de 7,5 px del icono hacia la izquierda y un margen de 128,5 px antes del panel. Con el ajuste, el logotipo, los destinos y el perfil comparten eje dentro de 1 px, y el margen mide 32 px.

A 1280 × 720 se verificó el desplazamiento con rueda y el foco por teclado hasta Excel, con el nombre visible y sin desplazamiento horizontal. Se comprobó la persistencia de la preferencia y el retorno al menú completo en pantallas pequeñas. Pasaron nueve recorridos de navegación, 141 pruebas de Vitest, la comprobación de tipos y la compilación.

El cambio se limita a presentación. Se mantuvieron las reglas de visibilidad y se verificó el perfil de lectura individual. Sigue vigente el alcance de seguridad descrito arriba. La prueba visual se hizo en Chromium con datos ficticios.

### Etiquetas tras desplazar la barra compacta

El centro de la etiqueta de «Personas y cuentas» se separaba 286 px del centro del icono al desplazar la barra. Se mezclaban la posición dentro de la lista y la posición en pantalla. En Chromium con barras nativas los tres recorridos de ciclo-navegacion.spec.ts pasaron tras la corrección. La diferencia máxima admitida es de 1 px al usar el puntero, avanzar con Tab, desplazar la lista con foco y redimensionar de 1920 × 969 a 1440 × 840.
