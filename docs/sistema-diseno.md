# Libro de estilo de Tayka GRC

**Propuesta en revisión.** Abre [la guía local](http://localhost:8080/diseno) tras el [primer arranque](../README.md#primer-arranque-local). El menú cambia la sección que aparece después de `#` en la dirección. Copia esa dirección para compartir un ejemplo con quien también tenga el proyecto en marcha.

La [ruta `/diseno`](../routes/web.php) está disponible en desarrollo local y pruebas. En producción queda deshabilitada. Los ejemplos usan datos ficticios y las decisiones de revisión se simulan en el navegador. Usa información inventada al probarlos.

Para comprobar el foco, el contraste y los indicadores de riesgo sin depender del color, sigue la [revisión de accesibilidad](accesibilidad.md#cómo-repetir-la-revisión).

## Apariencia de Tayka GRC

En la cabecera, junto a la campana, y en **Mi perfil → Datos y foto → Apariencia** se puede elegir **Claro**, **Oscuro** o **Sistema**. Sistema es el valor inicial. Sigue los cambios del dispositivo en el momento. La selección se guarda en la cuenta y se recupera al iniciar sesión en otro equipo. El acceso y la configuración inicial del segundo factor siguen al dispositivo.

Usa Tab para llegar al selector, Intro o Espacio para abrirlo, las flechas para cambiar de opción y Escape para cerrarlo. Al cambiar de tema se conservan los filtros, el contenido de los formularios y las series de los gráficos. Si falla el guardado, sigue activa la última selección confirmada.

### Accesibilidad

Abre **Accesibilidad** en la guía o en el inicio de sesión. Dentro de Tayka GRC, abre **Apariencia → Accesibilidad** en la cabecera o en el perfil. Puedes combinar **Mayor contraste**, **Texto ampliado** y **Reducir movimiento**. El navegador recuerda los ajustes para este sitio. **Restablecer ajustes** conserva el tema de tu cuenta.

Consulta la [revisión de accesibilidad visual y de teclado](accesibilidad.md) para interpretar las matrices sin depender del color, elegir contornos de campos y comprobar el foco.

### Foco en campos y buscadores

Cada control muestra una única señal de foco. El indicador ocupa dos píxeles y aumenta a tres con mayor contraste o colores forzados. Su tamaño no desplaza los elementos adyacentes.

- Para una entrada independiente usa `TField` o `ds-input`. El contorno se ajusta al borde redondeado. Si hay un error, conserva el color de validación y su mensaje.
- En los buscadores de menús, `ds-search-row` agrupa la lupa y la entrada. La línea inferior recorre la fila completa. La marca de selección pertenece a la opción elegida.
- Para un campo compuesto, usa `ds-focus-group` en el contenedor y `ds-focus-target` en el control principal que es hijo directo. El área editable de un editor se reconoce por `contenteditable`. Las acciones independientes de buscar, cerrar o quitar una etiqueta conservan su propio foco.

Comprueba con Tab, flechas y Escape que siempre se distingue el destino del teclado. Las [pruebas de foco](../tests/browser/foco-compuesto.spec.ts) cubren la guía, Controles, la matriz RACI y el editor.

### Interacción en pantallas táctiles

| Situación | Decisión para Tayka GRC | Referencia |
| --- | --- | --- |
| Cabecera, acciones, campos y opciones | Con puntero principal de baja precisión, reserva al menos 48 × 48 px CSS para los botones y las opciones. Amplía la zona pulsable sin estirar los iconos. Usa `ds-touch-target` en acciones independientes y `ds-toolbar` en la cabecera. | [Google web.dev](https://web.dev/articles/accessible-tap-targets) y [Apple HIG](https://developer.apple.com/design/human-interface-guidelines/buttons) |
| Búsqueda | `TField` de tipo `search` y `TSelectMenu` ofrecen una acción de borrado cuando hay texto editable. Tab permite llegar a la acción. Al borrar, el foco vuelve a la entrada y se mantienen las demás selecciones. | [Apple sobre campos](https://developer.apple.com/design/human-interface-guidelines/text-fields) y [búsqueda en IBM Carbon](https://carbondesignsystem.com/components/search/usage/) |
| Operación en curso | `TButton` conserva su etiqueta y ancho, queda deshabilitado y expone `aria-busy`. El indicador sustituye al icono o aparece bajo el texto. Para operaciones largas acompáñalo con un estado específico como «Cargando archivo…». | [Microsoft Fluent 2](https://fluent2.microsoft.design/components/web/react/core/spinner/usage/) |
| Formularios en paneles | El cuerpo se lee de arriba abajo. Usa `grid-cols-1` en móvil, ajusta los controles nativos al ancho útil y reserva el desplazamiento lateral para el contenedor propio de una tabla o matriz. Mantén el contador de navegación en una sola línea. | [Apple sobre distribución](https://developer.apple.com/design/human-interface-guidelines/layout) y [reajuste de W3C](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html) |

Comprueba a 320, 390 y 430 px que las fechas y el adjunto de nombre largo respetan los márgenes. Desliza en diagonal, cambia de solicitud y comprueba que se puede ampliar el contenido. Mantén el gesto de zoom disponible. La prueba automática mide las cajas y el desplazamiento. El rebote al soltar el dedo requiere comprobación en el teléfono.

En [Botones](http://localhost:8080/diseno#botones), desmarca **Mostrar icono** y activa **En carga** para comprobar que la acción conserva su posición. En [Formularios](http://localhost:8080/diseno#formularios), filtra el tipo de activo y borra el texto para recuperar las opciones.

### Búsqueda global

Al enfocar la cabecera con un toque, un clic, ⌘ K o Ctrl K, muestra las búsquedas recientes de esa cuenta y sesión en la pestaña. Permite repetirlas y borrarlas. Guarda como máximo cinco consultas confirmadas. Si el navegador bloquea el almacenamiento, la búsqueda sigue funcionando en memoria.

Muestra secciones al escribir. A partir de dos caracteres y tras una pausa de 300 ms, incorpora hasta cinco registros autorizados. Descarta respuestas anteriores y conserva la búsqueda completa si fallan las sugerencias. Con las flechas se recorren los destinos y con Escape se vuelve al campo. Ajusta el panel al espacio visible sobre el teclado móvil.

Las sugerencias y los resultados completos usan `SearchSnippet` para los documentos. Muestra el estado de la versión con texto y permite que el fragmento se ajuste al ancho disponible. Usa `mark` y negrita para las coincidencias. Renderiza cada fragmento como texto literal y mantén un único enlace por resultado hacia la versión autorizada.

En una coincidencia semántica, indica **Por significado** sin resaltar palabras ausentes del texto original. En una evidencia identifica el control visible, período, página o unidad y método de lectura. Conserva el mismo destino en sugerencias y resultados. La lectura debe permitir cotejar el archivo con teclado y en pantalla estrecha. Distingue la revisión de la lectura y la aprobación de la evidencia con etiquetas explícitas. Las comparaciones privadas muestran el estado y el recuento de cada grupo en texto.

### Comparación en la guía

Abre la [guía en modo oscuro](http://localhost:8080/diseno?tema=oscuro#inicio). Usa **Modo oscuro** en la cabecera para comparar la misma sección con la presentación clara. El selector admite Espacio e Intro. Los datos de los ejemplos se conservan al alternar. Puedes compartir la URL de la sección con el tema elegido.

Para comprobar el contraste en escritorio, compara la [matriz de riesgos](http://localhost:8080/diseno?tema=oscuro#riesgos), los [estados y alertas](http://localhost:8080/diseno?tema=oscuro#estados), los [diálogos](http://localhost:8080/diseno?tema=oscuro#dialogos) y la [tabla de controles](http://localhost:8080/diseno?tema=oscuro#tablas). En [Colores](http://localhost:8080/diseno?tema=oscuro#colores) puedes comprobar pares de contraste y descargar la paleta activa como JSON.

| Uso | Valor oscuro | Criterio |
| --- | --- | --- |
| Página y paneles | `#0B141E` y `#132430` | Separar las superficies de trabajo |
| Texto principal y secundario | `#E8F2F6` y `#A2B8C5` | Mantener legibles las cifras, fechas y ayudas |
| Acción principal | `#4DD9C1` con texto `#062C2B` | Usar el acento turquesa para la acción y el foco |
| Campos y separadores | `#88A6B6` y `#314553` | Reservar el borde más visible para los campos |

La [paleta oscura](../resources/css/design-theme.css) se comparte con todos los módulos. En la guía, `?tema=oscuro` permite probarla sin cambiar la cuenta. Usa `text-on-brand` en acciones de color, `text-on-inverse` en navegación y las parejas de fondo y texto de cada estado, como `bg-danger-soft text-danger`. El radar vuelve a leer los colores al cambiar el tema. El QR conserva su fondo blanco y los documentos exportados mantienen su formato de impresión.

## Trabajo en escritorio

- A 1280 × 720, reserva la primera pantalla para datos y la acción principal del módulo. Usa el espacio adicional a 1440 × 900 para comparar columnas. Si hay muchos filtros, muestra los valores aplicados al plegarlos.
- Usa pestañas para tareas independientes, como en Excel. Ofrece el alta desde el listado y deja una salida clara para cancelar. Distingue las decisiones que requieren confirmación de las consultas de solo lectura.
- Mantén los títulos de columna y el identificador de la fila a la vista en matrices anchas. El desplazamiento debe quedar dentro de la matriz. En listas, usa el nombre del registro y el cargo correspondiente para que se puedan comparar sin abrir fichas.
- Revisa el [recorrido de cada módulo](auditoria/experiencia.md) con `sh bin/review-ux`. Inspecciona las dos resoluciones de escritorio antes de comprobar regresiones en pantallas pequeñas.

## Fundamentos

### [Colores](http://localhost:8080/diseno#colores)

Elige el color por su función. Los tokens son valores con nombre que comparten los componentes. Puedes descargarlos desde la guía. Al escribir una vista, usa las clases de Tailwind CSS 4 definidas en [`resources/css/app.css`](../resources/css/app.css).

| Clase | Color | Dónde usarla |
| --- | --- | --- |
| `text-ink` | `#102f3c` | Títulos, nombres de controles y valores que hay que comparar |
| `text-muted` | `#526775` | Ayudas, identificadores y fechas |
| `text-brand` | `#08796b` | Enlaces y acciones sobre fondos claros |
| `border-control` | `#657d8b` | Contornos que permiten reconocer un campo |
| `border-line` | `#e1e7ec` | Separadores entre grupos y contornos de paneles |
| `bg-soft` | `#f6f8fa` | Fondo de página y superficies de ejemplo |

En un estado como «Aprobada», acompaña el color con la palabra y un icono de confirmación para que se entienda también en escala de grises.

### [Tipografía](http://localhost:8080/diseno#tipografia)

Usa **Manrope** (`font-display`) en títulos e **Inter** (`font-sans`) en párrafos, controles y datos. Elige el nivel del encabezado por el orden del contenido. En «Texto de prueba» escribe un nombre largo y compara cómo se lee en cada nivel de la [escala tipográfica](../resources/js/Design/TypeSection.vue).

| Uso | Tamaño e interlineado | Peso | Ejemplo |
| --- | --- | --- | --- |
| Página | 32 / 40 px | 800 | Solicitud de evidencias |
| Sección | 24 / 32 px | 700 | Revisión trimestral de accesos |
| Panel | 18 / 28 px | 700 | Correcciones recibidas |
| Subtítulo | 16 / 24 px | 700 | Matriz de permisos |
| Cuerpo | 14 / 20 px | 400 | Quedan dos documentos por revisar. |
| Etiqueta | 14 / 20 px | 500 | Fecha de revisión |
| Ayuda | 12 / 16 px | 400 | Indica cuándo revisaste el documento. |

Escribe en castellano con mayúscula inicial. Nombra el objeto en los títulos y empieza las acciones con un verbo, como «Crear control» o «Limpiar filtros». Alinea las cifras comparables con `tabular-nums`. Acompaña el porcentaje con su base cuando ayude a interpretarlo, por ejemplo «4 de 5 filiales · 80 %».

### [Espaciado](http://localhost:8080/diseno#espaciado)

Acerca las piezas que se leen juntas y separa las que requieren otra decisión. Prueba `gap-2` entre icono y texto, `gap-3` entre acciones, `gap-5` entre campos y `p-6` dentro de un panel amplio. En una pantalla estrecha, deja que los botones pasen a otra línea con `flex-wrap` y apila los campos antes de recortar sus etiquetas.

### [Iconos](http://localhost:8080/diseno#iconos)

Importa por nombre desde `lucide-vue-next`. Usa `Plus` para crear, `Download` para descargar y `X` para cerrar. Si hay texto visible, oculta el icono decorativo a los lectores de pantalla con `aria-hidden="true"`. El espacio `#icon` de `TButton` ya lo hace. Si el botón solo muestra un icono, dale un nombre que identifique el objeto, como `aria-label="Ver detalle de Gestión de accesos"`.

## Componentes

Los [componentes Vue](../resources/js/Design) usan TypeScript. PrimeVue 4 aporta controles en modo `unstyled` y Tailwind define su aspecto. Reutiliza `TButton` y `TField` para mantener el mismo foco, espaciado y comportamiento entre vistas. Para consultar una composición completa, abre el archivo de la sección correspondiente.

### [Botones](http://localhost:8080/diseno#botones)

| Variante de [`TButton`](../resources/js/Design/TButton.vue) | Cuándo elegirla | Ejemplo |
| --- | --- | --- |
| `primary` | Acción principal del grupo | Crear control |
| `secondary` | Alternativa visible | Exportar |
| `ghost` | Acción auxiliar que se repite | Ver detalle |
| `danger` | Acción destructiva | Eliminar |

En la vista previa cambia entre `sm`, `md` y `lg`. Parte de `md` para formularios y comprueba si `sm` resulta cómodo en las filas de una tabla. Activa «En carga» para ver cómo `loading` bloquea otra pulsación mientras se procesa la acción. Usa `disabled` si falta un requisito y explica cerca del botón cómo cumplirlo.

### [Formularios](http://localhost:8080/diseno#formularios)

En **Tipo de activo** puedes probar el [menú de selección única](../resources/js/Design/TSelectMenu.vue). Abre la lista y escribe parte del nombre, con o sin tildes. La marca indica el valor actual. Pulsa en cualquier punto de una fila para elegirla. Con teclado, usa Intro o Espacio para abrir, las flechas para moverte e Intro para confirmar. Escape cancela la búsqueda y Tab continúa al campo siguiente.

Para añadir un selector, conserva un `<select class="ds-input">` con etiqueta visible y opciones de texto. [La aplicación](../resources/js/app.ts) monta el menú compartido en todas las vistas, incluidos filtros y diálogos. Usa `v-model` o el evento `change` habitual. Puedes agrupar opciones con `optgroup` y deshabilitar las que no correspondan. Si el campo admite varios cargos, utiliza el [selector múltiple de responsabilidades](../resources/js/Pages/Identity/Organization/PositionPicker.vue).

Pon una etiqueta visible en cada [`TField`](../resources/js/Design/TField.vue). Usa `hint` para indicar qué se espera y `placeholder` para un ejemplo. Cuando hay un error, el componente sustituye la ayuda por el mensaje asociado al campo. Propón una corrección concreta, como «Indica qué evidencia necesitas».

Este ejemplo se puede probar en un componente dentro de `resources/js/Pages`. Envía el formulario vacío y después escribe un nombre para comprobar que se retira el error.

```vue
<script setup lang="ts">
import { ref } from 'vue'
import { FileText } from 'lucide-vue-next'
import TButton from '../Design/TButton.vue'
import TField from '../Design/TField.vue'

const evidencia = ref('')
const revisado = ref(false)
</script>

<template>
    <form class="grid gap-5" novalidate @submit.prevent="revisado = true">
        <TField
            v-model="evidencia"
            label="Evidencia solicitada"
            hint="Nombra el documento que necesitas revisar."
            placeholder="Informe de accesos"
            :error="revisado && !evidencia.trim() ? 'Indica qué evidencia necesitas.' : ''"
            required
        >
            <template #icon><FileText /></template>
        </TField>
        <TButton type="submit" class="justify-self-start">Validar campo</TButton>
        <p role="status">{{ revisado && evidencia.trim() ? 'Campo válido' : '' }}</p>
    </form>
</template>
```

#### Selección de empresas y controles

Usa [CompanySelection](../resources/js/Design/CompanySelection.vue) para seleccionar varias empresas mediante casillas con leyenda, recuento y opción global de tres estados. La fila completa activa la casilla. La marca, el texto y el foco distinguen la selección incluso sin percepción del color. En pantallas estrechas se usa una columna. Si el grupo está definido, propone sus empresas autorizadas en el alta. Reserva **Todas las empresas** para la acción colectiva. Los destinos, el recuento y los avisos se calculan exclusivamente con empresas. El nombre del grupo pertenece a la cabecera de contexto. Sin grupo pide una selección explícita si hay varias opciones. Al editar, recupera los destinos guardados y evita que un filtro retire asignaciones.

En [ControlTargets](../resources/js/Pages/Compliance/Shared/ControlTargets.vue), cada control aparece una vez. **Elegir empresas** despliega las excepciones y conserva el servicio y período cuando hay más de un destino. Mantén visibles los límites y las asociaciones obligatorias. Una operación de empresa, como registrar una obligación legal, usa directamente las casillas de empresas.

### [Estados](http://localhost:8080/diseno#estados)

Usa [`TStatus`](../resources/js/Design/TStatus.vue) para el resultado y [`TProgress`](../resources/js/Design/TProgress.vue) para la magnitud. Nombra siempre lo que mide cada barra. Reserva `neutral` para «Sin evaluar», `info` para «En revisión», `success` para «Aprobada», `warning` para «Por vencer» y `danger` para «Vencida».

```vue
<TProgress :value="100" label="Implementación corporativa" />
<TStatus tone="warning">Verificación pendiente</TStatus>
```

En «Cobertura del control», pasa de «Cinco filiales» a «Evidencia vencida». Al vencer el último respaldo suficiente de México, la verificación vuelve a pendiente. El avance sigue al 100 % y el riesgo residual conserva su valor y fecha hasta una nueva evaluación. Es la [regla de vigencia de evidencias](../GRC-alcance-funcional.md#23-solicitudes-y-revisión-de-evidencias).

Para la respuesta de la interfaz, indica qué aparecerá cuando la lista esté vacía, qué se consulta durante la carga y cuántos elementos llegaron al terminar. Si falla la consulta, explica qué ocurrió y ofrece «Reintentar». Usa `role="status"` para el progreso y `role="alert"` para un error que requiera atención inmediata.

### [Tablas](http://localhost:8080/diseno#tablas)

La [tabla de controles](../resources/js/Design/TablesSection.vue) combina `DataTable` y `Column` de PrimeVue. Identifica las filas con `dataKey`, habilita `sortable` en cada columna, incluida Gestión, y aplica clases y nombres accesibles a las partes internas mediante `pt`. En móvil, reúne responsable, avance y verificación junto al nombre del control. Mantén visibles las opciones de orden de todas las cabeceras y el acceso al detalle.

Usa [TSortHeader](../resources/js/Design/TSortHeader.vue) en tablas nativas y su variante `as="div"` en listas con cabecera. [useTableSort](../resources/js/Design/tableSort.ts) ordena una copia de las filas filtradas por textos, números, fechas ISO o claves compuestas. La primera activación ordena de menor a mayor y la siguiente invierte el sentido. El icono y el nombre accesible informan del orden. Mantén cada grupo con sus filas dependientes y el total en el pie. Si el servidor pagina, ordena antes de dividir los resultados.

En Riesgos, coloca el estado de evaluación junto a los escenarios. Al aplicarlo o limpiarlo conserva la posición y el foco, incluso cuando la lista quede vacía. Las dos matrices mantienen el método, la escala y la distribución. Sus ejes fijos representan coordenadas.

Prueba a buscar «gestion» sin tilde y filtrar por «Pendiente». Abre «Gestión de accesos» y pulsa Escape. El foco debe volver al botón que abrió el detalle. Busca «CT-002» con el mismo filtro para comprobar que «Sin coincidencias» permite recuperar la lista con «Limpiar filtros».

### Navegación en escritorio

Agrupa los destinos por tarea en [navigation.ts](../resources/js/navigation.ts). Deja a mano Resumen, Bandeja, Acciones y Comunicaciones. Reúne el trabajo de cada área en Cumplimiento, Activos y riesgos, Terceros, Organización y Gobierno. Mantén Excel al final. Muestra solo los destinos habilitados para la cuenta y omite grupos vacíos. La búsqueda de funciones utiliza los mismos permisos.

Cada botón de grupo controla su propia lista e indica su estado con `aria-expanded`. Al entrar por un enlace, abre el grupo del destino, conserva los demás y marca solo la opción actual con `aria-current`. Si hay varios grupos abiertos, permite desplazar la lista sin perder el acceso al perfil. Recuerda la selección por cuenta en la pestaña.

La cabecera identifica dónde estás. Mantén la URL específica al cambiar de tarea, aunque varias compartan una misma página. Por ejemplo, las solicitudes se consultan en Evidencias y las políticas publicadas en Biblioteca.

**Contraer barra lateral** deja 72 px para los iconos y devuelve el espacio al contenido. El nombre de cada opción aparece al pasar el puntero o enfocar con teclado. **Expandir barra lateral** recupera los 240 px. El navegador guarda la preferencia si admite almacenamiento local. En pantallas pequeñas el menú se abre completo.

En modo compacto, alinea los iconos con el logotipo y el perfil. Reserva el mismo espacio a ambos lados cuando el sistema muestra la barra de desplazamiento. Mantén el indicador sobre el fondo oscuro y permite llegar al último destino con rueda o teclado. A 1920 px de ancho, deja 32 px entre el menú contraído y el contenido del panel.

Mantén cada etiqueta centrada junto a su icono al desplazar la lista o cambiar el tamaño de la ventana, tanto con el puntero como con el teclado. Ocúltala cuando el icono salga del área visible.

### [Diálogos y avisos](http://localhost:8080/diseno#dialogos)

Usa `ds-dialog` con una cabecera `ds-dialog-header` y un cuerpo `ds-dialog-body`. El título y el botón «Cerrar» permanecen visibles al recorrer el contenido. Permite llegar a la última acción con teclado y en una pantalla baja. Las [pruebas de desplazamiento](../tests/browser/dialog-scroll.spec.ts) verifican la posición del botón y el retorno del foco.

Un clic que empieza y termina fuera del diálogo solicita el mismo cierre que Escape. Arrastrar desde un campo hacia afuera conserva el diálogo. Respeta las confirmaciones de descarte y los guardados en curso. Al mostrar los códigos de recuperación, requiere la confirmación explícita de que se han guardado antes de cerrar.

Explica el efecto de confirmar y nombra el objeto afectado. En una eliminación, ofrece «Cancelar» como foco inicial. Al cerrar con Escape, devuelve el foco a la acción de origen. Si la acción termina, anuncia el resultado y permite cerrar el aviso sin perder el contexto.

### [Gráficos](http://localhost:8080/diseno#graficos)

Compara series con la misma escala, usa marcas y trazos distintos y ofrece una tabla con los datos. En la cobertura del grupo, indica el denominador y distingue la implementación de la verificación. Al cambiar de control deben cambiar juntos el gráfico, los indicadores y la tabla.

## Patrones

### Fichas de consulta y edición

- En la primera vista identifica el registro, su alcance, el estado y la próxima decisión. En [RecordSummary](../resources/js/Design/RecordSummary.vue), usa `status` para los estados, `facts` para los datos comparables y el espacio de acción para el paso principal autorizado. Mantén los valores cero y distingue los datos pendientes.
- Abre la consulta junto al listado con la variante `panel` de [WorkDialog](../resources/js/Pages/Compliance/Shared/WorkDialog.vue). Conserva la búsqueda, los filtros y el foco de origen. En los expedientes con matrices o seguimiento extenso usa la página completa. Reserva el diálogo centrado para tareas breves.
- En Controles, muestra la madurez y su justificación en Resumen. Distribuye el detalle en Evidencias, Historial y Vínculos. Abre el formulario al elegir una acción. Protege las modificaciones sin guardar al volver o cerrar la ficha.
- Las decisiones sensibles deben explicar su efecto antes de confirmar. El historial se consulta por separado. Un enlace de consulta nunca debe iniciar una operación de escritura.

### Edición documental

La [redacción de documentos](gestion-documental.md) empieza en modo visual. Usa una barra con texto para identificar el formato activo y muestra las acciones de tabla al entrar en una celda. Deja la comparación y el código fuente como opciones. Mantén visibles el cierre y el guardado del borrador mientras se recorre el diálogo. Reserva espacio para que el pie deje a la vista los campos enfocados. Distingue en el historial la versión vigente de la última edición.

### [Matriz de riesgos](http://localhost:8080/diseno#riesgos)

El [panel ejecutivo](http://localhost:8080/) muestra el número de escenarios de cada celda. La ficha muestra su puntaje. Los [métodos guiados](riesgos-y-diligencia.md#elegir-el-método) usan una matriz por método y escala. El resumen GAP compara los niveles sobre cinco y acompaña el gráfico con los valores de cada control. Si hay menos de tres evaluaciones, usa barras.

La guía y el módulo comparten [TRiskMatrix](../resources/js/Design/TRiskMatrix.vue). En el listado se elige un escenario entre los resultados filtrados. En la ficha, la cuadrícula sigue visible con el formulario cerrado y en modo de lectura. Hasta diez niveles se muestran todos los cruces. En escalas mayores los ejes abrevian las marcas e incluyen los puntos evaluados.

Los marcadores distinguen la exposición inherente, la última evaluación y la proyección. La selección de una celda con el teclado o el puntero cambia solo la proyección. Conserva la fecha y el valor del residual actual. La escala de cinco por cinco y los umbrales son ilustrativos y quedan sujetos al método de evaluación que adopte la organización.

### [Revisión de evidencias](http://localhost:8080/diseno#patrones)

La [revisión de evidencias](../resources/js/Design/PatternsSection.vue) combina etiquetas, progreso, lista y diálogo. Al diseñar una revisión, muestra la versión, la observación anterior y la corrección antes de pedir una decisión. Distingue la cantidad de evidencias aprobadas del porcentaje de implementación del control.

1. Empieza con ocho de diez evidencias aprobadas. La implementación ya está al 100 %.
2. Abre «Matriz de permisos», justifica una observación y aprueba el acta. Quedan nueve aprobaciones y la verificación sigue pendiente.
3. Pulsa «Restablecer ejemplo» y aprueba las dos correcciones con sus respectivas justificaciones. El indicador llega a diez de diez y la verificación cambia a «Verificada».

Este ejemplo ilustra la presentación de una decisión. La [arquitectura](../Tayka-GRC-arquitectura.md#flujo-de-referencia--revisión-de-evidencia) asigna al servidor la autorización, la segregación de funciones y el registro de cada decisión por versión.

## Evidencias de seguridad del catálogo

Las comprobaciones se limitan a esta guía y se relacionan con la [matriz del proyecto](../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md).

| Referencia | Evidencia reproducible | Pendiente para la aplicación |
| --- | --- | --- |
| OWASP A01 y A02, MITRE ATT&CK T1190 | [Pest](../tests/Unit/DesignRoutesTest.php) comprueba que Laravel omite la ruta de diseño en producción. La [prueba local](../tests/Feature/DesignTest.php) comprueba las propiedades de la página y la denegación de Horizon. | Revisar rutas, permisos efectivos y exposición del despliegue final. |
| MITRE ATT&CK T1565 | [Revisión de evidencias](../tests/browser/design-patterns.spec.ts) y [diálogos](../tests/browser/design-dialogs.spec.ts) detectan escrituras al servidor durante los ejemplos. | Probar autorización, integridad del historial y auditoría en los módulos con persistencia. |
| CIS Controls 16.8 y 16.12 | El servicio de pruebas de la guía usa una red aislada con estado en memoria. El [hook](../.githooks/pre-commit) analiza PHP antes del commit. | Ejecutar análisis en CI y validar la separación de los entornos de despliegue. |

## Antes de publicar un cambio en la guía

- Actualiza el componente y su ejemplo en [`Design`](../resources/js/Design). Revisa el enlace directo en [la navegación](../resources/js/Design/navigation.ts).
- Recorre el ejemplo con teclado y en móvil. Comprueba foco visible, nombres accesibles, mensajes de error y lectura de etiquetas largas. Verifica el contraste de cada combinación de texto y fondo que cambies.
- Amplía las [pruebas de navegador](../tests/browser) cuando cambie una interacción y ejecuta las [comprobaciones locales](../README.md#comprobaciones-locales).

Quedan pendientes la aprobación de la propuesta visual y la revisión integral de accesibilidad y seguridad. La [matriz de seguridad](../openspec/changes/desarrollo-completo-tayka-grc/seguridad-validacion.md) recoge los controles, las evidencias previstas y los pendientes del proyecto.
