# Verificación del registro de eventos

El cambio parte del commit de perfiles en `dev` y se valida en una rama independiente. Los ensayos usan datos sintéticos y PostgreSQL aislado. Este documento contiene observaciones del laboratorio. Una investigación del entorno real requiere sus propios registros.

## Comportamiento comprobado

| Cuenta o intervención | Comprobación |
| --- | --- |
| P01 OSI | Entra por Bitácora, filtra, ordena, abre diferencias, sigue la correlación y lee las señales. La propia consulta genera evidencia. |
| P02 Dirección | Accede a indicadores. La URL directa del historial devuelve 403 y deja señal. |
| P03 Responsable de controles | Accede a controles. La consulta directa del historial queda denegada y registrada. |
| P04 Gestor de riesgos | Accede a riesgos. Se comprueba la denegación del historial. |
| P05 Responsable de acciones | Modifica el avance dentro del alcance. La identidad propuesta por el formulario se descarta. La cuenta sigue sin acceso al historial. |
| P06 Auditor | Consulta el expediente liberado. Se comprueban la ausencia de controles de escritura y el rechazo de la bitácora interna. |
| Técnico, comité y perfil personalizado de controles | La consulta del registro técnico deja tres rechazos 403 con identidades independientes. |
| Perfil personalizado de lectura corporativa | Lee metadatos. Ni la página ni la respuesta Inertia incluyen diferencias o rol de conexión. Pest verifica también delegación directa, revocación y denegación de una concesión local. |

Los [recorridos por perfil](../../../tests/browser/perfiles.spec.ts) se complementan con la [investigación desde la interfaz](../../../tests/browser/ciclo-eventos.spec.ts) y las [pruebas de autorización](../../../tests/Feature/SystemEvents/ConsultationTest.php).

## Reconstrucción desde dos fuentes

Se compararon las filas de PostgreSQL con lo que vio el OSI, en una misma instalación efímera con ejemplos. La cuenta P05 de este ensayo tenía el ID 56 y la acción el ID 4. Los identificadores cambian al recrear la base.

| Evento del ensayo | Qué quedó registrado |
| --- | --- |
| 922 | `actions` cambió de 17 % a 63 % bajo la cuenta 56. |
| 923 | La operación funcional `accion.avance` se vinculó al mismo cambio. |
| 924 | `request.identity_ignored` señaló el campo de identidad enviado por el cliente. |
| 925 | La petición POST terminó con respuesta 302 y resultado correcto. Las cuatro filas compartían la correlación generada por el servidor. |
| 1168 | Una intervención SQL posterior sobre el mismo registro modificó 63 % a 41 %. El OSI verificó desde la interfaz la diferencia y el rol de base, sin cuenta web ni correlación. |

Se comprobó el historial de 1.111 eventos contra el corte previo de 802 y se creó otro comprobante. Después del cambio directo, el contraste de 1.168 eventos con ese segundo corte también pasó. El comprobante se alojó en el contenedor de ensayo, fuera de PostgreSQL. En el recorrido automatizado repetible, la preparación simula otra transición directa de 63 % a 17 % para que P05 pueda iniciar la operación de la pantalla.

## Especificación y pruebas

- Antes de implementar se observaron ocho fallos de integridad por la ausencia de historial y verificador. Se comprobaron también fallos iniciales de contexto, los trece de consulta, la importación del módulo de Vitest y los dos flujos sin enlace de navegación en el navegador.
- Las ampliaciones se probaron en rojo antes de implementar identificación de tareas, privilegios por código, restricción de escritura, identidad propuesta y ocultación del resultado de texto libre de un simulacro. Las pruebas de [solicitudes](../../../tests/Feature/SystemEvents/RequestEventsTest.php) y [datos](../../../tests/Feature/SystemEvents/IntegrityTest.php) incluyen transacciones revertidas, credenciales, 2FA, errores, colas y tareas programadas.
- El verificador detectó alteraciones privilegiadas, eliminación intermedia, pérdida del tramo final frente al comprobante, archivo de comprobación inválido, disparadores desactivados y tabla nueva sin cobertura. Se rechazaron los intentos ordinarios de editar, borrar o vaciar el registro técnico.
- Las repeticiones completas, el ejercicio de SQL desde una segunda sesión, la [prueba de carga](../../../bin/verify-load), la [restauración](../../../bin/verify-recovery) y la sincronización del inventario de páginas Inertia corresponden a regresión e integración.

## Alcance operativo

La [guía de investigación y custodia](../../../docs/auditoria/integridad-eventos.md) documenta cómo comprobar el sistema, los límites del corte y el tratamiento de entradas incompletas. La [revisión de seguridad](../../../docs/auditoria/seguridad.md) vincula los controles con OWASP, MITRE ATT&CK y CIS. Permanecen abiertas la retención, la periodicidad del sellado, la conexión con un sistema de alertas externo y la necesidad de firma individual y tiempo independiente.

## Resultados de integración

| Verificación | Resultado |
| --- | --- |
| Pest sobre PostgreSQL | 959 pruebas correctas, 26.863 aserciones. Incluye los 33 casos de eventos y la protección del texto de simulacros. |
| Vitest, conector y tipos | 411 casos de interfaz, 15 del conector y comprobación de tipos correctos. Se actualizó el inventario de páginas por la nueva vista. |
| Compilación y formato | Vite completó la compilación. Pint verificó 732 archivos. Se comprobó el archivo de distribución con `bin/test-source`. |
| Playwright global | 321 casos correctos, dos omitidos por configuración y dos fallos de la misma prueba de biblioteca en escritorio y móvil. La cadena de 15.169 eventos coincidió con el comprobante previo. |
| Repeticiones de navegador | La simulación de biblioteca omitía `can_update` para el OSI. Al corregir ese dato pasaron los cuatro casos de biblioteca en ambos tamaños. La cobertura consolidada requiere datos UX y se probó con esa configuración en escritorio y con pantalla estrecha. |
| Aceptación desde cero | 15 casos correctos con ejemplos sintéticos, incluidos los tres recorridos de auditoría, los perfiles y la cobertura consolidada. Se comprobó el historial de 1.157 eventos con el corte inicial de 803. |
| Concurrencia y recuperación | Cuatro procesos y 40 consultas de panel con 1.000 riesgos y 1.000 acciones, un aviso y cadena verificada. La restauración aislada validó el corte de 13 eventos, dos versiones y un aviso. |

La primera integración de servidor detectó que faltaba el identificador de tarea en la proyección de la consulta. Se corrigió y se repitió la batería completa. El ensayo de actualización en una copia local detectó un trámite del circuito anterior pendiente de conciliación. Se mantuvo sin activar la instalación original. El [procedimiento operativo](../../../docs/operacion.md) requiere revisión por el OSI antes de habilitar accesos.
