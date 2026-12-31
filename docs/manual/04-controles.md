# 04 · Controles y aplicabilidad

Abre **Cumplimiento → Controles**. Si quieres comprobar un control existente, empieza en **Estado de controles**. Si vas a incorporar un servicio, prepara primero su alcance y decide qué controles le corresponden. Necesitas permisos de gestión corporativa para administrar el catálogo, declarar alcances y registrar la aplicabilidad. Las evaluaciones y evidencias dependen de tus permisos en cada empresa.

## Encontrar un control y comprobar su cobertura

1. En **Estado de controles**, busca el código o parte del nombre. Usa **Por verificar** para localizar controles implementados que aún necesitan respaldo.
2. Abre **Filtros**. Elige el país, la empresa cuando esté disponible, el alcance y la fecha de consulta. Pulsa **Filtrar** y revisa el corte que aparece junto al recuento.
3. Pulsa **Ver detalle**. Si hay varias aplicaciones, elige la empresa y el servicio en **Detalle por empresa y servicio**. Con una sola aplicación se abre directamente la ficha.
4. En **Resumen**, comprueba el período, el cargo responsable, la próxima revisión y el respaldo. En **Historial** puedes consultar evaluaciones anteriores y la edición utilizada.

![Estado de controles con columnas de implementación, evidencias, responsable y próxima revisión](imagenes/controles.png)

*En el ejemplo, las dos empresas implementaron el control de continuidad del portal. Solo una tiene respaldo vigente.*

Si cuatro de cinco empresas aplicables implementaron el control, el avance del grupo es del 80 %. Filtrar por una de ellas conserva el porcentaje corporativo. Con **Alcance parcial** solo puedes abrir las aplicaciones autorizadas. Si ves empresas sin decisión visible, revisa los filtros y la declaración antes de interpretar la cobertura.

![Detalle consolidado de un control con los servicios de las empresas del grupo](imagenes/control-grupo.png)

*Elige el servicio y comprueba sus fechas antes de registrar una evaluación.*

## Declarar el grupo y crear el alcance de un servicio

Necesitas al menos una empresa registrada en **Organización**. Si trabajas sin grupo, pasa al paso 3. Si antes había un grupo, puedes consultar sus declaraciones en **Historial de alcance** cuando esté disponible.

1. Para trabajar con el grupo, abre **Alcance del grupo → Crear declaración**. La declaración usa el único nombre definido en **Organización → Empresas**. Describe las actividades del SGSI, marca las sociedades incluidas y pulsa **Guardar declaración**.
2. Si buscas certificar ese conjunto, pulsa **Registrar solicitud de certificación**. Envía la solicitud al organismo por el canal externo acordado. Cuando recibas el certificado, usa **Registrar certificado**, completa la referencia, el organismo y las fechas, y pulsa **Guardar certificado**.
3. En **Marcos y alcances → Crear alcance**, selecciona todas las empresas declaradas o elige una empresa. Si trabajas sin grupo, selecciona la empresa que recibirá el servicio. Indica el nombre del servicio, las fechas, los procesos, las partes interesadas y sus necesidades.
4. Si utilizas CIS Controls, completa tanto la edición como el grupo de implementación **IG1**, **IG2** o **IG3**. Pulsa **Guardar alcance**.

Despliega el servicio en **Alcances del SGSI por servicio** y verifica las fechas. Si cambia la composición del grupo, usa **Nueva versión**. La declaración nueva conserva el historial. El certificado anterior mantiene su cobertura hasta que venza o se certifique la nueva versión. Para incorporar otra empresa a un servicio existente, registra su alcance y su decisión de aplicabilidad.

## Consultar ISO 27001 e ISO 27002

1. Abre **Catálogo ISO** y elige **Requisitos del SGSI** para consultar las cláusulas de ISO 27001 o **Controles del Anexo A** para trabajar con los controles.
2. Filtra por capítulo o familia y busca por código. Por ejemplo, escribe **A.5.1** para distinguir el control del requisito **5.1**.
3. Abre la referencia y revisa la edición y las páginas de origen. En el Anexo A encontrarás también el propósito y la orientación de ISO 27002. Consultar la guía mantiene intacto el número de controles evaluados.
4. Pulsa **Registrar aplicabilidad** desde la ficha para conservar la edición elegida.

Si el catálogo aparece vacío, pide a administración que compruebe la carga de las ediciones autorizadas. En **Resumen** de la ficha busca **Consultar control y guía ISO 27002** u **Orientación ISO 27002** para ediciones manuales.

## Registrar la declaración de aplicabilidad y revisar CIS Controls

1. En **Aplicabilidad → Registrar aplicabilidad**, selecciona el alcance y comprueba **Control y edición**. Si acabas de crear el primer alcance durante este proceso, ya estará seleccionado.
2. Elige **Aplica** o **No aplica**. Indica el cargo responsable, la fecha de revisión y la justificación. Para una exclusión, explica qué característica del servicio sustenta la decisión.
3. En un servicio compartido, revisa las empresas marcadas. Se proponen todas las que aún necesitan una decisión para ese control. Las que desmarques quedan pendientes y podrás decidirlas después.
4. Pulsa **Guardar decisión**. En **Declaración de aplicabilidad (SoA)**, abre **Ver detalle** y coteja las empresas, los períodos y la justificación. Cada empresa conserva sus propias evaluaciones y evidencias.

![Declaración de aplicabilidad con las decisiones y el avance por empresa](imagenes/aplicabilidad.png)

*Usa Ver detalle para distinguir los controles excluidos de los que aún tienen trabajo pendiente.*

Para incorporar una salvaguarda, entra en **Marcos y alcances → Añadir edición**. Completa código corporativo, nombre, marco **CIS Controls** y edición. Pulsa **Guardar edición** y registra la aplicabilidad. La edición CIS debe coincidir con la del servicio. Comprueba en **CIS Controls** las salvaguardas incluidas y excluidas. El avance se calcula sobre las elegidas.

## Vincular controles y reutilizar evidencia

1. En **Marcos y alcances → Vincular controles**, selecciona un requisito o control ISO y una salvaguarda CIS. Pulsa **Vincular** y comprueba el par de códigos en **Correspondencias**.
2. Abre la ficha del control de destino y ve a **Evidencias → Reutilizar respaldo de un control equivalente**. Revisa la versión y el período. Pulsa **Vincular evidencia**.

Si falta la opción, comprueba los permisos y el respaldo de origen. Debe estar vigente, corresponder a la misma empresa y servicio y cubrir el período exigido.

## Registrar una obligación en la matriz legal

1. En **Matriz legal → Agregar obligación**, escribe la norma, el artículo, la obligación y sus fechas de vigencia. Puedes hacerlo antes de registrar controles.
2. Revisa **Empresas a las que aplica**. Si hay un grupo, verás sus empresas autorizadas marcadas. Sin grupo se propone la única empresa disponible o se pide una selección cuando hay varias. Las declaraciones de servicio y la custodia documental son independientes de esta selección. Puedes usar **Todas las empresas** o marcar y desmarcar filas. Mantén al menos una empresa.
3. Selecciona el cargo responsable y pulsa **Guardar obligación**. Con varias empresas, cada una empieza pendiente y tendrá su propia fila. Con una sola, puedes indicar el estado y elegir una evidencia aprobada y vigente de esa empresa.
4. Para cambiar el estado, el cargo o la evidencia de una empresa, abre **Editar** en su fila. Puedes mantener el respaldo, reemplazarlo o elegir **Dejar sin evidencia**. Las demás conservan sus respaldos y estados. Un vínculo previo con un control sigue disponible en el detalle.

Al editar, la selección recupera las empresas que puedes modificar, incluso con filtros activos. Los datos de la norma y su vigencia se actualizan para las marcadas. Si desmarcas una, su fila sale de la matriz y conserva su historial. Para reincorporarla, edita una de las filas restantes. Cuando se incorpore una empresa al grupo, revisa si le corresponde cada obligación existente.

Busca por nombre de empresa, norma, artículo o texto de la obligación. Para distinguir obligaciones vencidas y futuras usa **Vigencia de la obligación** y la fecha de consulta.

## Evaluar la implementación y verificar el respaldo

1. Desde la ficha del servicio, abre **Nueva evaluación** o **Reevaluar madurez**. Si aparece **Asignar cargo**, completa la asignación pendiente.
2. Elige **En proceso** o **Implementado**, revisa el cargo y justifica el estado con hechos observables. En **Documento asociado** puedes elegir una versión vigente de la biblioteca.
3. Selecciona una evidencia aprobada y vigente para valorar la madurez. En una primera evaluación puedes guardar la implementación aunque aún falte evidencia. Usa **Ir a Evidencias** para tramitar el respaldo.
4. Pulsa **Guardar evaluación**. Verifica el registro en **Historial**. Incluso desde una consulta histórica, la evaluación nueva recoge la fecha y las medidas de hoy.

![Ficha de control con el resumen del alcance y opciones de implementación, evidencias e historial](imagenes/ficha-control.png)

*El estado de implementación y la verificación del respaldo se comprueban por separado.*

Un control puede alcanzar el 100 % de implementación y seguir pendiente de verificación. Revisa que las evidencias cubran todo el período de cada alcance aplicable. Si vence el único respaldo suficiente, se conserva la implementación y el riesgo residual mantiene su último valor y fecha hasta la reevaluación.

## Programar una medida y registrar su prueba

1. En **Implementación → Medidas y pruebas → Agregar medida**, define nombre, responsable, intervalo en días, primera revisión, procedimiento y pasos. Escribe una comprobación por línea. Marca cada control una vez y usa **Elegir empresas** para ajustar sus servicios y períodos. Pulsa **Guardar medida**.
2. Si el procedimiento ya existe, usa **Vincular medida existente → Vincular medida**. Cada alcance mantiene sus pruebas y resultados.
3. Pulsa **Registrar prueba**. Selecciona la fecha de ejecución y una evidencia aprobada que la cubra. Marca cada paso como **Conforme** o **No conforme**, añade observaciones y pulsa **Enviar a revisión**.
4. Otra persona autorizada debe abrir **Procedimiento e historial de pruebas**, elegir la prueba, aprobar o rechazar el registro, explicar el motivo y pulsar **Guardar revisión**.

Comprueba la próxima prueba. La aprobación conserva los pasos fallidos. Si los hay, abre **Acción correctiva** en el resultado aprobado para gestionar el seguimiento.

## Registrar resultados de CIS Benchmarks

1. Comprueba que el activo existe en **Inventario**. Abre **Marcos y alcances → CIS Benchmarks → Registrar prueba**.
2. Selecciona el activo e indica tecnología, perfil, versión, fuente y fecha. Elige **Conformidad**, **Fallo**, **Excepción** o **Sin evaluar** y pulsa **Registrar resultado**.
3. Busca el activo en **Buscar pruebas** y comprueba el perfil, la fecha y el resultado.

Para varias pruebas, usa **Importar Excel**. Copia los encabezados indicados en el mismo orden, usa una sola hoja XLSX de hasta 1.000 filas y 2 MB y pega únicamente valores. Admite los resultados `pass`, `fail`, `exception` y `untested`. Pulsa **Importar pruebas**. Una fórmula o fila inválida bloquea el libro completo.

## Comparar madurez, brechas y radar

1. En la evaluación, abre **Qué significa cada nivel**. Selecciona el nivel actual y el objetivo en la escala inspirada en COBIT, de 0 a 5. Activa **Análisis detallado** para añadir la proyección y justificar cada nivel. Guarda la evaluación.
2. Abre **Madurez → Análisis GAP**. Filtra por tema o usa **Elegir controles → Aplicar selección**. Con **Ver alcances** puedes comparar los servicios de un control.
3. Resta el nivel actual al objetivo. Con actual 2 y objetivo 4, la brecha es 2 aunque proyectes llegar a 3. Los promedios excluyen alcances sin evaluar. El nivel 0 sí cuenta. Comprueba cuántas evaluaciones tienen proyección.
4. Con cinco o más controles evaluados, usa **Configurar radar**, elige entre cinco y diez y pulsa **Aplicar al radar**. Enfoca un código para ver los niveles y el número de alcances. Abre **Tabla de niveles del radar** para comparar los valores de cada control sin depender del gráfico. **Usar mayores brechas** recupera la selección automática.

![Análisis GAP con niveles de madurez por control y comparación de brechas](imagenes/analisis.png)

*La revisión de privilegios tiene nivel actual 4 y objetivo 5. Pulsa Ver alcances para comprobar cómo se distribuye la brecha entre los servicios evaluados.*

## Trabajar como responsable de controles

Con P03, elige la empresa autorizada y abre el control. Puedes consultar su estado, evaluar madurez y proyección, registrar pruebas y vincular respaldos del período a los que tengas acceso. También puedes consultar y crear solicitudes de evidencia. El OSI debe conceder aparte la descarga de archivos, la revisión del trabajo de terceros o la decisión de aplicabilidad. En **Mis accesos** comprueba la fuente y vigencia antes de pedir una ampliación.

---

[← Inventario y dependencias](03-inventario.md) · [Índice del manual](README.md) · [Biblioteca y evidencias →](05-documentos.md)
