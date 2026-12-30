# Verificación del control de acceso

Todas las pruebas utilizan cuentas y expedientes sintéticos. Los recorridos del navegador usan la instalación de pruebas y el segundo factor de cada cuenta. El catálogo coteja 272 operaciones, incluidas las 182 configurables, las reservadas y las contextuales.

| Perfil | Alcance evaluado | Límite comprobado |
| --- | --- | --- |
| P01 OSI | Mantenimiento y gestión de perfiles, catálogo con 235 operaciones y registro de hallazgos | El beneficiario no vota su propia designación. La baja de un OSI requiere otro OSI. |
| P02 Dirección | Resumen e indicadores, por empresa o grupo | No adquiere medición ni gestión de fuentes. |
| P03 Responsable de controles | Evaluación, pruebas, reutilización, consulta y creación de solicitudes | La descarga, la revisión y las obligaciones legales requieren permisos propios. |
| P04 Gestor de riesgos | Siete operaciones sobre el escenario y su tratamiento | La aceptación, los ciclos y la aprobación de excepciones quedan fuera de la plantilla. |
| P05 Responsable de acciones | Registro, empresa o grupo. Consulta, causa, avance y respaldo | Se rechazan el cierre por avance y los cambios mixtos de responsable o plazo sin permiso. |
| P06 Auditor | Solo la auditoría designada, con contenido liberado y día final incluido | Sin facultades internas, otros expedientes, escrituras ni bitácora general. Probados el cierre y la revocación. |
| Personalizado, soporte, comité | Creación, publicación, versión, reemplazo y decisiones | La publicación no concede acceso. Se prueban las 182 operaciones juntas en un perfil de ensayo y el rechazo de las demás. Soporte y comité no administran perfiles. |

## Evidencia y transición

- La matriz de producto se coteja con la [matriz aprobada](matriz.csv). Las pruebas de [catálogo](../../../tests/Feature/Rbac/CatalogTest.php) y [permisos](../../../tests/Feature/Rbac/PermissionsTest.php) verifican los pares históricos y los cortes entre empresas. El [inventario de entradas](../../../tests/Support/AccessBoundaries.php) permite detectar controladores, trabajos y herramientas sin clasificación.
- Las 43 combinaciones históricas corresponden a 18 recursos. Bitácora solo permite consulta. Control y terceros agregan actualización, documentos y cambios agregan aprobación y las evidencias agregan aprobación, creación, carga y prórroga. En el resto se comprueban consulta y gestión. Los derechos se resuelven por acción o gestión histórica en la misma familia y ámbito. Una referencia de inventario sin tipo no autoriza registros. No se traduce un código desconocido.
- Se comprobaron los fallos iniciales de autorización, publicación, lectura externa, cierre, acceso al original en el ZIP, separación legal y control de importación. Las enumeraciones exhaustivas de P06 y del perfil personalizado son regresiones posteriores. El [recorrido de perfiles](../../../tests/browser/perfiles.spec.ts) valida destinos permitidos, sesiones y límites del menú. Las pruebas de servidor fuerzan además peticiones directas y conflictos entre permisos.
- La prueba de migración repite el ciclo antes de emitir concesiones y bloquea una reversión que perdería historial. Las pruebas de recuperación se ejecutan en una instalación temporal. El [procedimiento operativo](../../../docs/operacion.md) exige resolver discrepancias por instalación, revisar trámites de soporte, corregir referencias sin tipo y retirar accesos incompatibles antes de habilitar el servicio.
- Prueba de carga aislada con cuatro procesos y 40 lecturas de 1.000 riesgos y 1.000 acciones visibles. Se observaron 80 a 81 consultas, mediana de 164,5 ms, percentil 95 de 430,4 ms y máximo de 484,6 ms. Se entregó un aviso. Estas mediciones describen el entorno local.
- Los controles, pruebas y límites se detallan en [seguridad](../../../docs/auditoria/seguridad.md). La verificación de CI está en el flujo de calidad, que ejecuta el mismo comando local de Larastan.

## Comprobaciones de integración

Se ejecutaron los comandos de `bin/verify` por separado. Pest llegó a 918 casos correctos y una denegación de anexo pendiente mientras se integraba la corrección. Tras corregirla, pasaron 58 pruebas de biblioteca y revisión y una repetición de 116 casos de los módulos afectados, incluidas las comprobaciones de permiso y la matriz completa de P06. Los grupos se superponen. No se suman sus totales.

Pasaron 407 pruebas Vitest, 15 del conector local, la comprobación de tipos y la compilación. Vite mantiene una advertencia de tamaño de paquete. Se comprobó el rechazo del archivo de código alterado, la recuperación en una instalación temporal, Pint y ambas especificaciones en modo estricto.

Playwright ejercitó los proyectos de escritorio y móvil. La primera ejecución de 323 casos tuvo 315 aciertos, dos omisiones de la propia batería y seis fallos. Se repitieron tras la compilación definitiva, incluyendo los perfiles, la lectura de documentos y los controles. La autenticación y el cambio de contraseña esperan la confirmación del servidor hasta 15 segundos en las pruebas. Este margen no modifica los tiempos ni los requisitos de sesión de la aplicación.

En la repetición pasaron 45 de 46 recorridos. El restante, cambio de contraseña, pasó al repetirlo en ambos tamaños con un solo trabajador. Las pruebas omitidas por la batería no se contabilizan como aprobadas. Antes del commit se revisaron los archivos preparados y el mensaje, y Larastan terminó sin errores en el contenedor sobre el índice. El resultado del flujo remoto se consulta tras publicar.
