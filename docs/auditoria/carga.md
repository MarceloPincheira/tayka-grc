# Carga y concurrencia en local

Ejecuta `sh bin/verify-load` después del [arranque local](../../README.md#primer-arranque-local). Necesita las imágenes locales del proyecto. El script crea su propia red interna, Redis para caché y colas, PostgreSQL en memoria y la base `tayka_test_load`. Al salir elimina solo ese proyecto efímero y sus volúmenes. La [prueba](../../tests/LoadFixture.php) valida entorno, conexión y nombre de la base antes de migrar. Se comprobó que la invocación directa en web se rechaza antes de acceder a datos.

## Resultado del ensayo

En Docker local linux/arm64, cuatro procesos PHP independientes se sincronizaron después del arranque de Laravel. Cada uno realizó diez lecturas con un usuario de consulta por empresa. Se incluyeron 1.000 riesgos con evaluación residual, 1.000 acciones y un riesgo en una segunda empresa sin acceso. Se validaron todas las cifras, el umbral, el aislamiento y las 40 entradas de bitácora.

| Medida | Resultado durante la auditoría |
| --- | ---: |
| Procesos en la ejecución | 7, 8, 9 y 10 |
| Lecturas completas | 40 de 40 |
| Consultas SQL por lectura | 31 a 32 |
| Mediana | 21,5 ms |
| Percentil 95 | 78,2 ms |
| Máximo | 85,1 ms |
| Intentos de registrar el mismo evento | 4 |
| Trabajos encolados / mensajes visibles / trabajos fallidos | 1 / 1 / 0 |

Los procesos también intentaron entregar la misma notificación y se procesó la copia de Redis. La prueba falla si no se llega a un único mensaje y una única salida marcada como entregada.

En una segunda ejecución simultánea con la verificación de integración, los procesos 6, 7, 8 y 9 repitieron las 40 lecturas con 31 a 32 consultas y un único aviso. Se midieron 32,1 ms de mediana, 107,2 ms en el percentil 95 y 180,9 ms de máximo. La variación entre las dos ejecuciones aconseja medir en condiciones controladas antes de fijar objetivos.

## Interpretación

El cronómetro incluye resolución de empresas y lectura del panel con bitácora. Los percentiles usan rango superior sobre las 40 muestras. Las consultas incluyen la primera carga de roles en cada proceso. El ensayo no mide red, arranque HTTP, serialización Inertia, navegador, almacenamiento remoto ni concurrencia sostenida de usuarios. No hay controles ni archivos pesados en esta carga. Repetir con la distribución prevista de empresas, respaldos y permisos en el entorno de destino antes de fijar umbrales.
