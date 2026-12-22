<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { ArrowLeft, ArrowRight, Download, FileSpreadsheet, History, Plus, Search, ShieldCheck, Upload } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import PositionHint from '../../Design/PositionHint.vue'
import MappingEditor from './Components/MappingEditor.vue'
import Preview from './Components/Preview.vue'
import WorkbookPicker from './Components/WorkbookPicker.vue'
import { filterBatches, type Batch, type Entry, type Mapping, type Plan } from './types'

const props = defineProps<{
    companies: Entry[], company: number | null, modules: Record<string, string>, templates: Mapping[],
    headers: Record<string, string[]>, fields: Record<string, string>, positions: Entry[],
    staffed: Record<number, number[]>, archivedTemplates: boolean, batches: Batch[], preview: Plan | null,
    canImport: boolean, canBenchmark: boolean,
}>()
const page = usePage()
const editor = ref(false)
const batchSearch = ref('')
const visibleBatches = computed(() => filterBatches(props.batches, props.templates, batchSearch.value))
function clearSearch() {
    batchSearch.value = ''
    document.getElementById('buscar-carga')?.focus()
}
const tabs = computed(() => [
    { key: 'exportar', label: 'Exportar', icon: Download },
    ...(props.canImport ? [{ key: 'acciones', label: 'Importar acciones', icon: Upload }] : []),
    ...(props.canBenchmark ? [{ key: 'cis', label: 'Importar CIS', icon: ShieldCheck }] : []),
    ...(props.canImport ? [{ key: 'historial', label: 'Historial', icon: History }] : []),
])
const requested = new URL(page.url, 'https://tayka.local').searchParams.get('tab')
const tab = ref(tabs.value.find(t => t.key === requested)?.key ?? 'exportar')
const selected = ref<number | null>(props.templates[0]?.id ?? null)
const mapping = computed(() => props.templates.find(item => item.id === selected.value))
const previewTemplate = computed(() => props.templates.find(item => item.id === props.preview?.template_id))
const companyName = computed(() => props.companies.find(item => item.id === props.company)?.name)
const companyUrl = computed(() => '/intercambio/empresas/' + props.company)
const upload = useForm({ file: null as File | null })
const benchmark = useForm({ file: null as File | null })
const busy = computed(() => upload.processing || benchmark.processing)
const module = ref(Object.keys(props.modules)[0] ?? '')
const headers = computed(() => module.value === 'actions' && mapping.value
    ? mapping.value.columns.map(col => col.header) : props.headers[module.value] ?? [])
const exportUrl = computed(() => companyUrl.value + '/exportar/' + module.value +
    (module.value === 'actions' && mapping.value ? '?template=' + mapping.value.id : ''))

watch(selected, () => upload.resetAndClearErrors())
function navigate(key: string) {
    if (key === 'acciones' && !mapping.value) selected.value = props.templates[0]?.id ?? null
    const switched = tab.value !== key
    tab.value = key
    const url = '/intercambio?company=' + props.company + '&tab=' + key
    if (url !== page.url) router.replace({
        url, preserveScroll: true, preserveState: true,
        props: current => switched ? { ...current, success: null, errors: {} } : current,
    })
}
function changeCompany(event: Event) {
    router.get('/intercambio', { company: (event.target as HTMLSelectElement).value, tab: props.preview ? 'historial' : tab.value })
}
function saved(id: number) {
    editor.value = false
    selected.value = id
    navigate(tab.value)
}
function review() {
    if (!mapping.value || !upload.file || busy.value) return
    upload.post('/intercambio/plantillas/' + mapping.value.id + '/cargas', { onSuccess: () => { upload.reset() } })
}
function importCis() {
    if (!benchmark.file || busy.value) return
    benchmark.post(companyUrl.value + '/benchmarks', { onSuccess: () => {
        benchmark.reset()
        navigate('cis')
    } })
}
</script>

<template>
    <Head title="Intercambio Excel" />
    <header class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-[32px] leading-10 font-extrabold">Intercambio Excel</h1>
            <p class="ds-description">{{ preview ? 'Revisa las diferencias y el estado de cada fila antes de confirmar.' :
                tab==='acciones' ? 'Elige la plantilla y comprueba los cambios antes de importar.' :
                tab==='cis' ? 'Usa la plantilla de pruebas para validar los resultados del archivo.' :
                tab==='historial' ? 'Consulta las cargas anteriores y retoma las pendientes.' :
                'Elige la empresa y el módulo que quieres descargar.' }}</p>
        </div>
        <label v-if="companies.length" class="grid w-full min-w-0 gap-1.5 font-medium sm:w-72">Empresa
            <select :value="company" class="ds-input w-full min-w-0 font-normal" :disabled="busy" @change="changeCompany">
                <option v-for="item in companies" :key="item.id" :value="item.id">{{ item.name }}</option>
            </select>
        </label>
    </header>
    <section v-if="!company || !Object.keys(modules).length" class="ds-panel">
        <h2 class="ds-title">{{ company ? 'Sin módulos disponibles' : 'Sin empresas disponibles' }}</h2>
        <p class="ds-description">{{ company ? 'Se necesita permiso de consulta para el módulo de origen y la empresa seleccionada.' : 'Registra una empresa en Organización para intercambiar archivos.' }}</p>
    </section>
    <template v-else-if="preview && previewTemplate">
        <Link :href="'/intercambio?company=' + company + '&tab=historial'" class="mb-4 inline-flex items-center gap-2 font-semibold text-brand">
            <ArrowLeft :size="16" aria-hidden="true" />Volver al historial
        </Link>
        <Preview :key="preview.id + preview.revision + preview.reverted_at" :plan="preview" :mapping="previewTemplate" :positions :staffed :company />
    </template>
    <template v-else>
        <nav v-if="tabs.length > 1" class="mb-5 grid grid-cols-2 gap-x-2 border-b border-line sm:flex sm:gap-5" aria-label="Operaciones de Excel">
            <button v-for="item in tabs" :key="item.key" type="button" :aria-current="tab === item.key ? 'page' : undefined"
                class="flex items-center gap-1.5 border-b-2 py-3 text-left text-sm font-semibold"
                :class="tab === item.key ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'"
                :disabled="busy" @click="navigate(item.key)">
                <component :is="item.icon" :size="16" class="shrink-0" aria-hidden="true" />{{ item.label }}
            </button>
        </nav>

        <section v-if="tab === 'exportar'" class="ds-panel grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] xl:gap-10">
            <div class="grid min-w-0 content-start gap-5">
                <div>
                    <h2 class="ds-title">Exportar registros</h2>
                    <p class="ds-description">Elige un módulo para ver las columnas del Excel.</p>
                </div>
                <label class="grid min-w-0 gap-1.5 font-medium">Módulo
                    <select v-model="module" class="ds-input w-full min-w-0 font-normal">
                        <option v-for="(title, key) in modules" :key="key" :value="key">{{ title }}</option>
                    </select>
                </label>
                <div v-if="module === 'actions'" class="grid min-w-0 gap-2">
                    <label class="grid min-w-0 gap-1.5 font-medium">Formato de columnas
                        <select v-model="selected" class="ds-input min-w-0 font-normal">
                            <option :value="null">Predeterminado</option>
                            <option v-for="item in templates" :key="item.id" :value="item.id">{{ item.name }}</option>
                        </select>
                    </label>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <button v-if="canImport" class="inline-flex items-center gap-1 py-1 text-sm font-semibold text-brand hover:underline" @click="editor = true">
                            <Plus :size="15" aria-hidden="true" />Nueva plantilla
                        </button>
                        <a v-if="mapping" class="py-1 text-sm font-semibold text-brand hover:underline" :href="exportUrl + '&blank=1'">Descargar plantilla vacía</a>
                    </div>
                </div>
                <a :href="exportUrl" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2 font-semibold text-on-brand hover:bg-brand-hover sm:justify-self-start">
                    <Download :size="16" aria-hidden="true" />Descargar Excel
                </a>
            </div>
            <div class="min-w-0 rounded-xl bg-soft p-4 sm:p-5" aria-live="polite">
                <div class="flex items-center gap-3">
                    <FileSpreadsheet class="shrink-0 text-brand" :size="26" aria-hidden="true" />
                    <div class="min-w-0">
                        <h3 class="font-bold wrap-anywhere">{{ modules[module] }} · {{ companyName }}</h3>
                        <p class="text-sm text-muted">XLSX · {{ headers.length }} columnas</p>
                    </div>
                </div>
                <ol class="mt-4 grid gap-x-5 sm:grid-cols-2" aria-label="Columnas del archivo">
                    <li v-for="(title, index) in headers" :key="index" class="flex items-center gap-2.5 border-t border-line py-2 text-sm wrap-anywhere">
                        <span class="grid size-6 shrink-0 place-items-center rounded bg-white text-xs font-semibold text-brand" aria-hidden="true">{{ String.fromCharCode(65 + index) }}</span>{{ title }}
                    </li>
                </ol>
            </div>
        </section>

        <section v-else-if="tab === 'acciones' && canImport" class="ds-panel">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="ds-title">Importar acciones</h2>
                    <p class="ds-description">Podrás revisar y corregir las filas antes de aplicar cambios en {{ companyName }}.</p>
                </div>
                <TButton v-if="templates.length" variant="secondary" :disabled="busy" @click="editor = true">
                    <template #icon><Plus /></template>Nueva plantilla
                </TButton>
            </div>
            <p v-if="archivedTemplates" class="mt-4 text-sm text-muted">Las plantillas que usaban cuentas quedaron archivadas. Usa una plantilla con el cargo responsable.</p>
            <div v-if="!mapping" class="mt-5 rounded-xl bg-soft p-5">
                <h3 class="font-bold wrap-anywhere">Crea la primera plantilla de {{ companyName }}</h3>
                <p class="ds-description mb-4">Indica los encabezados de tu Excel o usa los sugeridos. Podrás reutilizar la plantilla en próximas cargas.</p>
                <TButton @click="editor = true"><template #icon><Plus /></template>Nueva plantilla</TButton>
            </div>
            <div v-else class="mt-6 grid gap-6 border-t border-line pt-5 xl:grid-cols-[2fr_3fr] xl:gap-10">
                <div class="grid min-w-0 content-start gap-3">
                    <label class="grid min-w-0 gap-1.5 font-medium">1. Elige una plantilla
                        <select v-model="selected" class="ds-input min-w-0 font-normal" :disabled="busy">
                            <option v-for="item in templates" :key="item.id" :value="item.id">{{ item.name }}</option>
                        </select>
                    </label>
                    <a class="inline-flex items-center gap-2 justify-self-start font-semibold text-brand" :href="companyUrl + '/exportar/actions?blank=1&template=' + mapping.id">
                        <Download :size="16" aria-hidden="true" />Descargar plantilla vacía
                    </a>
                    <details class="text-sm">
                        <summary class="font-medium text-brand">Ver columnas y formato</summary>
                        <ol class="my-2 list-decimal pl-5 wrap-anywhere"><li v-for="col in mapping.columns" :key="col.field">{{ col.header }}</li></ol>
                        <p class="text-muted">Usa fechas AAAA-MM-DD y el nombre exacto del cargo. Los orígenes admitidos son risk, incident, finding y topic.</p>
                    </details>
                    <details v-if="positions.length" class="text-sm">
                        <summary class="font-medium text-brand">Consultar cargos</summary>
                        <ul class="mt-2 max-h-44 overflow-auto">
                            <li v-for="position in positions" :key="position.id">{{ position.name }}
                                <span v-if="!staffed[company]?.includes(position.id)" class="text-muted"> · Sin titular vigente</span>
                            </li>
                        </ul>
                    </details>
                </div>
                <form class="grid min-w-0 content-start gap-4" @submit.prevent="review">
                    <PositionHint v-if="!positions.length" :positions :staffed />
                    <WorkbookPicker :key="mapping.id" v-model="upload.file" label="2. Selecciona el archivo de acciones" :disabled="busy || !positions.length"
                        :error="upload.errors.file" @update:model-value="upload.clearErrors('file')" />
                    <TButton type="submit" class="justify-self-start" :loading="upload.processing" :disabled="!upload.file || !positions.length">
                        Revisar archivo<ArrowRight :size="16" aria-hidden="true" />
                    </TButton>
                </form>
            </div>
        </section>

        <section v-else-if="tab === 'cis' && canBenchmark" class="ds-panel">
            <h2 class="ds-title">Importar resultados de CIS Benchmarks</h2>
            <p class="ds-description">Si todas las filas son válidas, se guardarán en {{ companyName }} al importar. Si hay errores, se rechazará el archivo completo.</p>
            <div class="mt-6 grid gap-6 border-t border-line pt-5 xl:grid-cols-[2fr_3fr] xl:gap-10">
                <div class="grid content-start gap-3">
                    <h3 class="font-medium">1. Prepara los resultados</h3>
                    <a class="inline-flex items-center gap-2 font-semibold text-brand" :href="companyUrl + '/exportar/benchmarks?blank=1'">
                        <Download :size="16" aria-hidden="true" />Descargar plantilla de pruebas
                    </a>
                    <details class="text-sm">
                        <summary class="font-medium text-brand">Ver valores admitidos</summary>
                        <p class="mt-2 text-muted">Usa una fila por activo y prueba. En la columna «result» escribe pass, fail, exception o untested. Para la fecha usa AAAA-MM-DD.</p>
                    </details>
                </div>
                <form class="grid min-w-0 content-start gap-4" @submit.prevent="importCis">
                    <WorkbookPicker v-model="benchmark.file" label="2. Selecciona el archivo de resultados" :disabled="busy"
                        :error="benchmark.errors.file" @update:model-value="benchmark.clearErrors('file')" />
                    <TButton type="submit" class="justify-self-start" :loading="benchmark.processing" :disabled="!benchmark.file">
                        <template #icon><ShieldCheck /></template>Validar e importar
                    </TButton>
                </form>
            </div>
        </section>

        <section v-else-if="tab === 'historial' && canImport" class="ds-panel">
            <h2 class="ds-title">Mis cargas de acciones</h2>
            <p class="ds-description">Abre una carga de {{ companyName }} para retomar la revisión o consultar el resultado.</p>
            <div v-if="!batches.length" class="mt-5 rounded-xl bg-soft p-5">
                <p class="mb-3 font-medium">Todavía no has cargado acciones en esta empresa.</p>
                <TButton variant="secondary" @click="navigate('acciones')">Importar acciones</TButton>
            </div>
            <div v-else class="mt-4 flex flex-wrap items-end gap-3">
                <TField id="buscar-carga" v-model="batchSearch" type="search" label="Buscar carga" placeholder="Número o nombre de plantilla" class="min-w-0 grow">
                    <template #icon><Search /></template>
                </TField>
                <TButton v-if="batchSearch" variant="ghost" @click="clearSearch">Limpiar búsqueda</TButton>
                <p role="status" class="w-full text-muted">
                    {{ visibleBatches.length ? visibleBatches.length + ' de ' + batches.length + ' cargas visibles' : 'No hay cargas que coincidan con tu búsqueda.' }}
                </p>
            </div>
            <ul v-if="visibleBatches.length" class="mt-4 divide-y divide-line">
                <li v-for="item in visibleBatches" :key="item.id">
                    <Link :href="'/intercambio?batch=' + item.id" class="flex items-center gap-3 rounded-lg px-2 py-4 hover:bg-soft">
                        <FileSpreadsheet :size="20" class="shrink-0 text-brand" aria-hidden="true" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-brand">Carga #{{ item.id }} · {{ templates.find(t => t.id === item.template_id)?.name }}</p>
                            <p class="mt-1 text-xs text-muted">{{ new Date(item.created_at).toLocaleString('es-CL') }}</p>
                        </div>
                        <TStatus v-if="item.reverted_at" tone="neutral">Revertida</TStatus>
                        <ArrowRight :size="17" class="shrink-0 text-brand" aria-hidden="true" />
                    </Link>
                </li>
            </ul>
        </section>
        <MappingEditor v-if="editor && canImport" :company :company-name :fields @saved="saved" @close="editor = false" />
    </template>
</template>
