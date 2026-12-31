# 06 · Riesgos y acciones

Usa **Activos y riesgos → Riesgos** (`/riesgos`) para responder tres preguntas. ¿Qué puede pasar? ¿Cuánto riesgo queda con los controles que funcionan hoy? ¿Qué vas a hacer con ese resultado?

![Recorrido desde la evaluación inherente hasta la reevaluación tras tratar el riesgo](diagramas/riesgos.svg)

*El inherente mide la exposición inicial. El residual incorpora los controles verificados. La decisión orienta el plan y la reevaluación permite comprobar su efecto.*

## Registrar un escenario y elegir el método

Necesitas permiso de gestión de riesgos en la empresa, un cargo propietario y acceso al activo o proceso del inventario. Para asociar controles también necesitas poder consultarlos.

1. Pulsa **Registrar riesgo**. En **Escenario** describe un evento concreto, por ejemplo «Interrupción de la reserva de salas». Busca primero ese título para evitar duplicados.
2. Elige la empresa y el método. Usa **Por activo** si vas a valorar un elemento del inventario y **Por proceso** si quieres estudiar una actividad. El método queda fijo durante la vida del escenario.
3. Elige **Propietario (cargo)** y el activo o proceso. Distingue la **Amenaza**, por ejemplo un corte de corriente, de la **Vulnerabilidad**, como carecer de alimentación de respaldo. Marca los **Controles asociados** que correspondan.
4. Pulsa **Registrar riesgo** y abre el título guardado. Comprueba la empresa, el número y el cargo. Si falta el activo o proceso, revisa la empresa y tu acceso en **Inventario** antes de volver a intentarlo.

## Calcular el riesgo inherente

1. En la fila del escenario, pulsa **Evaluar**. Si ya estás en la ficha, elige **Evaluar riesgo o simular cambios**.
2. En **Tipo de evaluación**, elige **Inherente**. Indica la fecha y valora la exposición antes de aplicar los controles.
3. Completa los factores del método. Revisa la operación que aparece en pantalla, justifica los valores y pulsa **Registrar evaluación**.

| Método | Cómo comprobar el resultado |
| --- | --- |
| Por activo | Valora confidencialidad, integridad y disponibilidad de 1 a 5. Multiplica el promedio sin redondear por amenaza y vulnerabilidad, de 1 a 4. Con 5, 4 y 2, amenaza 4 y vulnerabilidad 2 obtienes 29,33 sobre 80. |
| Por proceso | Parte de probabilidad 1. Suma un punto por cada respuesta afirmativa sobre exposición, frecuencia, participación e incidentes. Multiplica por el impacto de 1 a 5. Tres respuestas afirmativas e impacto 5 dan 20 sobre 25. |
| Matriz simple | Multiplica probabilidad por impacto. Elige de 2 a 100 niveles. Hasta 10 niveles puedes elegir una celda. En escalas mayores usa los campos numéricos. |

## Registrar el residual o probar una mejora

1. Vuelve a abrir el formulario y elige **Residual actual**. Si ya existe un residual, el botón de la ficha se llama **Reevaluar o simular cambios**. En los métodos guiados, confirma el número y la fecha del último inherente disponible hasta ese día. Si falta, comprueba la fecha o registra primero el inherente.
2. En **Controles de esta evaluación**, selecciona los que respaldan la reducción. Deben estar verificados para la fecha elegida.
3. Por activo, conserva las tres dimensiones y revisa amenaza y vulnerabilidad. En el ejemplo anterior, al bajar los ejes a 2 y 1 obtienes 7,33 sobre 80.
4. Por proceso, si seleccionas controles, elige **Específico** o **Genérico**. Valora aplicación, seguimiento, responsabilidad, prevención y documentación. El promedio redondeado al entero más próximo determina el grado. Multiplica el inherente por el factor de la tabla. Sin controles, el factor es 1.

| Grado | Específica | Genérica |
| --- | --- | --- |
| 1 | 1 | 1 |
| 2 | 0,80 | 0,95 |
| 3 | 0,60 | 0,90 |
| 4 | 0,40 | 0,85 |
| 5 | 0,20 | 0,80 |

5. Justifica el resultado y pulsa **Registrar evaluación**. Comprueba la fecha, el autor y los respaldos en **Historial de evaluaciones**.
6. Para ensayar una mejora, elige **Simulación privada** y **Guardar borrador privado**. La proyección solo la ves tú. El valor vigente se mantiene hasta que registres otra evaluación.

![Ficha por activo con un riesgo inherente de 29,33 y residual de 7,33 sobre 80](imagenes/riesgo-activo.png)

*Por activo, el punto se desplaza cuando cambia la amenaza o la vulnerabilidad. El valor del activo se mantiene.*

![Ficha por proceso con un riesgo inherente de 20 y residual de 8 sobre 25](imagenes/riesgo-proceso.png)

*Por proceso, el punto mantiene sus coordenadas. En la ficha, la protección específica de grado 4 multiplica la base 20 por 0,40. El residual es 8 y su nivel es Alto.*

## Interpretar las matrices y localizar escenarios

![Distribución de riesgos con las matrices inherente y residual y la lista de escenarios](imagenes/riesgos.png)

*En la distribución general, la base de cada celda determina su color en ambas matrices. El número central cuenta escenarios y «Prom.» indica el promedio de sus puntajes registrados.*

1. En **Método y escala**, elige la combinación que quieres comparar. Lee el eje vertical y multiplícalo por el horizontal. Si la escala tiene bandas, compara la inicial de la celda con la leyenda. La banda se mantiene aunque haya cero casos.
2. Por activo, la base de la cuadrícula de 4 × 4 va de 1 a 16. Las bandas son **B** (Bajo, 1–4), **M** (Medio, 5–8), **A** (Alto, 9–12) y **C** (Crítico, 13–16). La ficha valora el puntaje completo sobre 80, con límites superiores de 4, 18, 48 y 80.
3. Por proceso, la escala de 5 × 5 usa **B** (Bajo) desde 0, **M** (Moderado) desde 3, **A** (Alto) desde 5, **C** (Crítico) desde 10 y **E** (Extremo) desde 15. Con probabilidad 4 e impacto 5, la base sigue en 20, banda **Extremo**, aunque una protección específica de grado 4 reduzca el puntaje a 8.
4. Pulsa un contador con casos para revisar sus escenarios. **Estado de evaluación** filtra la lista inferior y conserva ambas matrices. En **Resumen**, alterna **Inherente** y **Residual actual** para ver cada fase.
5. En escalas simples de más de diez niveles, las dos matrices comparten las filas y columnas con evaluaciones. Si aparecen los selectores **Filas de probabilidad** y **Columnas de impacto**, elige los tramos que contienen las coordenadas buscadas. Entre las matrices simples, solo la de 5 × 5 tiene bandas de color.
6. Para comparar métodos en **Escenarios registrados**, pulsa **Inherente**, **Residual actual** o **Proyectado**. El orden usa el porcentaje del máximo de cada escala. En orden descendente, 4 de 4 (100 %) aparece antes que 12 de 25 (48 %). Al volver de una ficha con **Matriz de riesgos**, se conservan la búsqueda, la empresa, el método y el orden.

## Decidir cómo tratar el riesgo

1. Revisa el residual y el criterio de tu organización. El color por sí solo no autoriza una aceptación.
2. En **Aceptaciones y excepciones**, abre **Aceptar riesgo o solicitar una excepción**. Detalla condiciones, límites y, si corresponde, vencimiento.
3. Para aceptar, pulsa **Registrar aceptación** y comprueba la vigencia. Para una excepción, añade controles compensatorios y fecha de revisión, pulsa **Solicitar al comité** y sigue la decisión en **Abrir asunto**. Los vencimientos no se renuevan automáticamente.

## Compartir una acción y verificar su resultado

![Plan de tratamiento con acciones, responsables y avance](imagenes/acciones.png)

*Consulta primero el plan para reutilizar una acción que ya tenga responsable y plazo.*

1. Busca en **Acciones** (`/acciones`). Si falta la medida, vuelve al riesgo y pulsa **Crear acción**. Indica la tarea, el cargo y el plazo interno. Pulsa **Registrar acción**.
2. En **Orígenes y efectos**, usa **Añadir vínculo** y **Vincular registro** para asociar otros riesgos, incidentes, hallazgos o acuerdos aprobados. Abre **Evaluar efecto en este riesgo** y pulsa **Registrar efecto** para cada escenario.
3. Pulsa **Actualizar avance**, indica el porcentaje y pulsa **Guardar avance**. Para el cierre ordinario al 100 %, selecciona evidencia aprobada y vigente. Reprogramar el plazo interno conserva los compromisos con terceros.
4. Si procede de una prueba fallida, abre **Corrección, escalamiento y lecciones**. Documenta el **Análisis de causa raíz** y usa **Registrar ejecución** con justificación y respaldo vigente. El avance queda en 99 %.
5. Pide a otra persona autorizada que abra **Verificar eficacia o reabrir**. Debe documentar el criterio, elegir **Eficaz · cerrar** o **Ineficaz · reabrir** y pulsar **Registrar**. Excel también exige esta verificación para completar la corrección.
6. Vuelve al riesgo y reevalúa el residual para medir el efecto real del trabajo.

## Organizar y cerrar un ciclo de evaluación

1. Con permiso de gestión de riesgos en toda la empresa, abre **Ciclos de evaluación** (`/riesgos/ciclos`) y pulsa **Nuevo ciclo**. Define nombre, empresa, método, período y **Próxima revisión** posterior al fin.
2. Fija el **Umbral de apetito (%)** y explica el **Criterio de tratamiento**. Con 40 %, un residual de 10 sobre 25 está en el límite y 12 lo supera. Selecciona entre 1 y 500 escenarios y pulsa **Crear ciclo**.
3. En **Seguimiento**, abre el ciclo y filtra por **Pendientes**. Usa **Evaluar en la ficha** para completar fases dentro del período. Si ves **Actualizar residual**, registra el residual después del último inherente. Si ves **Verificación pendiente**, revisa los respaldos vigentes.
4. En **Revisar tratamiento**, elige **Reducir**, **Evitar**, **Transferir** o **Aceptar**. Justifica y pulsa **Guardar revisión**. Formaliza las aceptaciones y crea las acciones en la ficha correspondiente.
5. Cuando todo esté revisado, pulsa **Preparar cierre** y **Confirmar cierre**. El cierre es definitivo. Usa **Imprimir o guardar PDF** para conservar el informe y **Preparar siguiente ciclo** para repetir la revisión con nuevas fechas.

## Repartir el tratamiento

Con **Gestor de riesgos (P04)** puedes crear y editar escenarios, evaluar, simular, preparar el tratamiento y proponer excepciones. El comité decide la excepción. La aceptación y la gestión de ciclos requieren facultades adicionales.

Con **Responsable de acciones (P05)** abre **Acciones**, elige la tarea y registra causa, avance y respaldo de cierre. Puedes informar hasta el 99 %. La verificación, el cierre, el cambio de plazo y el cambio de responsable tienen permisos propios. Para limitar el encargo a una acción pide al OSI una asignación de registro.

---

[← Biblioteca y evidencias](05-documentos.md) · [Índice del manual](README.md) · [Incidentes, auditorías y continuidad →](07-incidentes.md)
