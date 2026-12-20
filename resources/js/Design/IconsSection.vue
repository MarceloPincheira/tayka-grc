<script setup lang="ts">
import { computed, ref } from 'vue'
import {
    Bell, Building2, CalendarDays, ChartColumn, Check, ChevronRight, CircleAlert, CircleCheck,
    CircleDashed, CircleX, ClipboardCheck, Copy, Download, Eye, FileSpreadsheet, FileText,
    FolderOpen, Info, LayoutDashboard, ListFilter, LockKeyhole, Mail, Pencil, Plus, Search,
    SearchX, Server, ShieldCheck, Trash2, TriangleAlert, Upload, UserRound, Users, X,
} from 'lucide-vue-next'
import TButton from './TButton.vue'
import { tokens } from './tokens'
import { useCopy } from './useCopy'

const catalogue = [
    { name: 'ShieldCheck', icon: ShieldCheck, label: 'Cumplimiento' },
    { name: 'ClipboardCheck', icon: ClipboardCheck, label: 'Auditoría' },
    { name: 'TriangleAlert', icon: TriangleAlert, label: 'Riesgos' },
    { name: 'FileText', icon: FileText, label: 'Documento' },
    { name: 'FolderOpen', icon: FolderOpen, label: 'Evidencias' },
    { name: 'FileSpreadsheet', icon: FileSpreadsheet, label: 'Hoja de cálculo' },
    { name: 'Building2', icon: Building2, label: 'Organización' },
    { name: 'Users', icon: Users, label: 'Equipos' },
    { name: 'UserRound', icon: UserRound, label: 'Responsable' },
    { name: 'LockKeyhole', icon: LockKeyhole, label: 'Permisos' },
    { name: 'Server', icon: Server, label: 'Activos' },
    { name: 'ChartColumn', icon: ChartColumn, label: 'Indicadores' },
    { name: 'LayoutDashboard', icon: LayoutDashboard, label: 'Panel ejecutivo' },
    { name: 'CalendarDays', icon: CalendarDays, label: 'Vencimiento' },
    { name: 'Bell', icon: Bell, label: 'Notificaciones' },
    { name: 'Mail', icon: Mail, label: 'Correo' },
    { name: 'Search', icon: Search, label: 'Buscar' },
    { name: 'ListFilter', icon: ListFilter, label: 'Filtrar' },
    { name: 'Plus', icon: Plus, label: 'Crear' },
    { name: 'Pencil', icon: Pencil, label: 'Editar' },
    { name: 'Trash2', icon: Trash2, label: 'Eliminar' },
    { name: 'Eye', icon: Eye, label: 'Ver detalle' },
    { name: 'Upload', icon: Upload, label: 'Subir' },
    { name: 'Download', icon: Download, label: 'Descargar' },
    { name: 'CircleCheck', icon: CircleCheck, label: 'Verificado' },
    { name: 'CircleDashed', icon: CircleDashed, label: 'Pendiente' },
    { name: 'CircleAlert', icon: CircleAlert, label: 'Advertencia' },
    { name: 'CircleX', icon: CircleX, label: 'Error' },
    { name: 'Info', icon: Info, label: 'Información' },
    { name: 'ChevronRight', icon: ChevronRight, label: 'Siguiente' },
]
const query = ref('')
const search = ref<HTMLInputElement>()
const size = ref(20)
const { copy, copied, failed } = useCopy()

function normalize(value: string) {
    return value.toLocaleLowerCase('es').normalize('NFD').replace(/\p{M}/gu, '')
}

const results = computed(() => {
    const term = normalize(query.value.trim())
    return catalogue.filter(item => normalize(item.name + ' ' + item.label).includes(term))
})

function clearSearch() {
    query.value = ''
    search.value?.focus()
}
</script>

<template>
    <section class="ds-panel @container min-w-0">
        <h2 class="ds-title">Biblioteca {{ tokens.icons.family }}</h2>
        <p class="ds-description">Busca por nombre o función y selecciona un icono para copiar el nombre del componente de Vue.</p>
        <div class="mt-5 grid items-end gap-4 @2xl:grid-cols-[1fr_auto]">
            <label class="relative flex min-w-0 items-center">
                <Search :size="17" aria-hidden="true" class="pointer-events-none absolute left-3 text-muted" />
                <input ref="search" v-model="query" type="search" aria-label="Buscar iconos"
                       placeholder="Buscar iconos" autocomplete="off"
                       class="ds-input w-full min-w-0 pl-10" />
            </label>
            <fieldset class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-2">
                <legend class="sr-only">Tamaño del icono en píxeles</legend>
                <span class="ds-label" aria-hidden="true">Tamaño en px</span>
                <div class="flex grow rounded-lg bg-[#f0f4f6] p-1">
                    <label v-for="value in tokens.icons.size" :key="value" class="grow cursor-pointer">
                        <input v-model="size" type="radio" name="icon-size" :value="value" :aria-label="value + ' px'" class="peer sr-only" />
                        <span class="block min-w-10 rounded-md py-2 text-center text-[13px] font-medium text-muted tabular-nums peer-checked:bg-white peer-checked:text-brand peer-checked:shadow-sm peer-focus-visible:outline-2 peer-focus-visible:outline-brand">
                            {{ value }}
                        </span>
                    </label>
                </div>
            </fieldset>
        </div>
        <div class="mt-5 mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
            <p role="status" class="font-medium tabular-nums">{{ results.length }} de {{ catalogue.length }} iconos</p>
            <p>Cuadrícula de 24 × 24 · Trazo de {{ tokens.icons.strokeWidth }} unidades</p>
        </div>
        <p role="status" class="sr-only">{{ copied && 'Se copió ' + copied }}</p>
        <p role="alert" class="sr-only">{{ failed && 'No se pudo copiar ' + failed }}</p>
        <ul v-if="results.length" aria-label="Iconos de Lucide" class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,8rem),1fr))] gap-3">
            <li v-for="item in results" :key="item.name">
                <button type="button" :aria-label="'Copiar ' + item.name" :aria-description="item.label"
                        class="group relative flex h-full min-h-28 w-full flex-col items-center justify-center gap-1 rounded-xl border px-1 py-3 transition-colors hover:border-brand hover:bg-teal-50/60 motion-reduce:transition-none"
                        :class="copied === item.name ? 'border-brand bg-teal-50' : 'border-line bg-white'"
                        @click="copy(item.name)">
                    <Copy :size="13" aria-hidden="true" class="absolute top-2 right-2 text-brand opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100" />
                    <span class="mb-1 grid size-8 place-items-center text-ink group-hover:text-brand">
                        <component :is="item.icon" :size="size" :stroke-width="tokens.icons.strokeWidth" aria-hidden="true" />
                    </span>
                    <code class="text-xs tracking-tight text-ink select-all">{{ item.name }}</code>
                    <span v-if="copied === item.name" class="inline-flex items-center gap-1 text-xs font-semibold text-brand">
                        <Check :size="13" aria-hidden="true" /> Copiado
                    </span>
                    <span v-else-if="failed === item.name" class="inline-flex items-center gap-1 text-xs text-danger">
                        <X :size="13" aria-hidden="true" /> Error al copiar
                    </span>
                    <span v-else class="text-xs text-muted">{{ item.label }}</span>
                </button>
            </li>
        </ul>
        <div v-else class="grid justify-items-center gap-3 rounded-xl border border-dashed border-line bg-soft p-8 text-center">
            <SearchX :size="24" class="text-muted" aria-hidden="true" />
            <p class="font-semibold">Sin coincidencias</p>
            <TButton variant="secondary" @click="clearSearch">Limpiar búsqueda</TButton>
        </div>
    </section>
</template>
