## Context

El nivel 6 de Larastan verifica los tipos. Los controladores de aplicación aún mezclan consultas, mutaciones e integraciones con Inertia. Por ejemplo, la ficha de control prepara acuerdos y referencias documentales dentro de dos bucles indexados.

## Goals / Non-Goals

Expresar cada flujo con nombres que permitan buscarlo desde la ruta. Mantener las firmas externas, la persistencia, las autorizaciones y el formato público de cada respuesta. No cambiar la UI ni introducir un repositorio o controlador base genérico.

## Decisions

- Validar entradas estructuradas con Data de Spatie. Mantener los identificadores de ruta y el usuario autenticado separados de los datos editables.
- Construir lecturas en Queries y utilizar los modelos, relaciones y scopes del dominio cuando correspondan. Evitar SQL y llamadas directas a Eloquent en los controladores. Reservar el constructor SQL para proyecciones, uniones y escrituras específicas fuera de HTTP. Distinguir lo visible de lo editable y reutilizar las políticas.
- Encapsular transacciones en Actions y compartir reglas mediante servicios. Dejar a la capa HTTP las redirecciones, las descargas y los detalles de protocolo.
- Usar nombres explícitos, argumentos y campos en líneas separadas, condiciones de salida temprana y métodos breves. Evitar mover bloques enteros sin descomponerlos o multiplicar capas para funciones triviales.
- Verificar automáticamente la independencia de DB y comprobar el flujo de controles con datos sintéticos. Revisar las líneas largas como señal de diseño y evitar límites arbitrarios que incentiven comprimir instrucciones.
- Agrupar los acuerdos por control y las acciones por empresa. Conservar la autorización de lectura de acuerdos aunque un actor pueda actualizar la decisión. Omitir las comprobaciones adicionales cuando el control carece de acuerdos resueltos.
- Compartir el filtro de vigencia de permisos de `PrivilegeRequest` entre navegación y autorización. Mantener la lógica de sesión en `SessionAccess` para que la verificación del segundo factor y el consumo del código permanezcan dentro del mismo bloqueo.

## Risks / Trade-offs

La extracción puede alterar respuestas parciales, la semántica de valores ausentes, la autorización por empresa o el número de consultas. Preservar el significado de los filtros, el momento de cada autorización y la carga agrupada. Verificar en bases aisladas con Pest, Larastan 6, Pint y recorridos de navegador.

## Evidencia del cambio

Las siguientes pruebas fallaron antes de implementar la separación correspondiente y se repitieron en verde.

| Prueba | Resultado inicial | Resultado tras la separación |
|---|---|---|
| [Dependencias HTTP](../../../tests/Unit/ControllerArchitectureTest.php) | Se detectaron llamadas a `DB` y modelos en controladores. Las ampliaciones detectaron la recarga de la vista previa y el acceso a datos en tres middleware. | La prueba recorre 33 controladores y 7 middleware sin detectar esas operaciones. |
| [Acuerdos de la matriz](../../../tests/Feature/Compliance/ComplianceTest.php) | Dos controles y dos empresas generaban cinco consultas de acuerdos. | Una consulta de acuerdos. Cada celda recibe las acciones permitidas de su empresa. |
| [Controles sin acuerdos](../../../tests/Feature/Compliance/ComplianceTest.php) | Se consultaban permisos adicionales de lectura de acuerdos para un asunto pendiente. | La consulta de acuerdos devuelve un conjunto vacío sin consultar esos permisos. |
| [Votos de comité](../../../tests/Feature/Risk/CommitteeTest.php) | Para cinco asuntos se ejecutaban cinco consultas de votos. | La prueba exige como máximo dos y comprueba la privacidad de las votaciones abiertas. |

Las pruebas existentes de sesión, vencimientos, exportaciones, descargas, documentos y permisos se ejecutaron como regresión. Los recuentos de consultas corresponden a las tablas indicadas en cada escenario. El tiempo total de la pantalla depende también del resto de consultas y del volumen de datos.
