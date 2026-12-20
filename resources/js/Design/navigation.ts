import {
    LayoutDashboard, Palette, Type, Scaling, Shapes, MousePointer2, TextCursorInput,
    BadgeCheck, Table2, ClipboardCheck, Grid3x3, PanelsTopLeft, ChartColumn,
} from 'lucide-vue-next'
import { defineAsyncComponent } from 'vue'
import DialogSection from './DialogSection.vue'
import RiskSection from './RiskSection.vue'
import OverviewSection from './OverviewSection.vue'
import ColorsSection from './ColorsSection.vue'
import TypeSection from './TypeSection.vue'
import SpacingSection from './SpacingSection.vue'
import IconsSection from './IconsSection.vue'
import ButtonsSection from './ButtonsSection.vue'
import FieldsSection from './FieldsSection.vue'
import StatesSection from './StatesSection.vue'
import PatternsSection from './PatternsSection.vue'

const ChartSection = defineAsyncComponent(() => import('./ChartSection.vue'))
const TablesSection = defineAsyncComponent(() => import('./TablesSection.vue'))

export const sections = [
    { id: 'inicio', name: 'Vista general', icon: LayoutDashboard, group: '', view: OverviewSection, description: 'Sistema de diseño de Tayka GRC' },
    { id: 'colores', name: 'Colores', icon: Palette, group: 'Fundamentos', view: ColorsSection, description: 'Consulta la paleta, copia valores y comprueba el contraste de texto y fondo.' },
    { id: 'tipografia', name: 'Tipografía', icon: Type, group: 'Fundamentos', view: TypeSection, description: 'Manrope para la jerarquía de títulos e Inter para leer textos y comparar datos.' },
    { id: 'espaciado', name: 'Espaciado', icon: Scaling, group: 'Fundamentos', view: SpacingSection, description: 'Ajusta el espacio entre elementos y compara radios de borde y sombras.' },
    { id: 'iconos', name: 'Iconografía', icon: Shapes, group: 'Fundamentos', view: IconsSection, description: 'Busca iconos de Lucide por su función y copia el nombre para usarlos en Vue.' },
    { id: 'botones', name: 'Botones', icon: MousePointer2, group: 'Componentes', view: ButtonsSection, description: 'Reserva la acción primaria para el siguiente paso y usa un verbo que explique el resultado.' },
    { id: 'formularios', name: 'Formularios', icon: TextCursorInput, group: 'Componentes', view: FieldsSection, description: 'Mantén visibles las etiquetas de los campos y explica cómo corregir cada error.' },
    { id: 'estados', name: 'Estados y alertas', icon: BadgeCheck, group: 'Componentes', view: StatesSection, description: 'Distingue el avance de implementación, la verificación de evidencias y el riesgo vigente.' },
    { id: 'tablas', name: 'Tablas', icon: Table2, group: 'Componentes', view: TablesSection, description: 'Filtra y ordena controles sin perder el contexto al consultar su detalle.' },
    { id: 'dialogos', name: 'Diálogos y avisos', icon: PanelsTopLeft, group: 'Componentes', view: DialogSection, description: 'Confirma acciones importantes, permite cancelar y comunica el resultado.' },
    { id: 'graficos', name: 'Gráficos', icon: ChartColumn, group: 'Componentes', view: ChartSection, description: 'Compara implementación y verificación mediante series diferenciadas y una tabla de valores.' },
    { id: 'riesgos', name: 'Matriz de riesgos', icon: Grid3x3, group: 'Patrones', view: RiskSection, description: 'Explora la probabilidad y el impacto sin modificar la última evaluación del riesgo.' },
    { id: 'patrones', name: 'Revisión de evidencias', icon: ClipboardCheck, group: 'Patrones', view: PatternsSection, description: 'Ocho evidencias ya están aprobadas. Revisa las dos versiones corregidas y justifica cada decisión.' },
]

export const groups = [...new Set(sections.map(section => section.group))]
