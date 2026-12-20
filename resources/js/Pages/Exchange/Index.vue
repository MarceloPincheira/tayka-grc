<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { Download, FileSpreadsheet, Plus, Upload } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import PositionHint from '../../Design/PositionHint.vue'
import MappingEditor from './MappingEditor.vue'
import Preview from './Preview.vue'
import type { Batch, Entry, Mapping, Plan } from './types'

const props = defineProps<{
    companies: Entry[], company: number | null, modules: Record<string, string>, templates: Mapping[],
    fields: Record<string, string>, positions: Entry[], staffed: Record<number, number[]>, archivedTemplates: boolean,
    batches: Batch[], preview: Plan | null,
    canImport: boolean, canBenchmark: boolean,
}>()
const editor = ref(false)
const selected = ref<number>()
const mapping = computed(() => props.templates.find(item => item.id === selected.value) ?? props.templates[0])
const previewTemplate = computed(() => props.templates.find(item => item.id === props.preview?.template_id))
const companyUrl = computed(() => '/intercambio/empresas/' + props.company)
const upload = useForm({ file: null as File | null })
const benchmark = useForm({ file: null as File | null })
const actionFile = ref<HTMLInputElement>()
const benchmarkFile = ref<HTMLInputElement>()
const module = ref('')
const exportUrl = computed(() => companyUrl.value + '/exportar/' + module.value +
    (module.value === 'actions' && mapping.value ? '?template=' + mapping.value.id : ''))
watch(() => props.modules, () => { if (!props.modules[module.value]) module.value = Object.keys(props.modules)[0] ?? '' }, { immediate: true })
watch(selected, () => { upload.reset(); if (actionFile.value) actionFile.value.value = '' })
function send(benchmarks: boolean) {
    const form = benchmarks ? benchmark : upload
    const url = benchmarks ? companyUrl.value + '/benchmarks' : '/intercambio/plantillas/' + mapping.value.id + '/cargas'
    form.post(url, { onSuccess() {
        form.reset()
        const input = benchmarks ? benchmarkFile.value : actionFile.value
        if (input) input.value = ''
    } })
}
function file(event: Event) { return (event.target as HTMLInputElement).files?.[0] ?? null }
function changeCompany(event: Event) {
    router.get('/intercambio', { company: (event.target as HTMLSelectElement).value })
}
</script>

<template>
    <Head title="Intercambio Excel" />
    <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[32px] leading-10 font-extrabold">Intercambio Excel</h1>
            <p class="ds-description">Exporta registros y revisa las diferencias antes de cargar acciones.</p>
        </div>
        <label v-if="companies.length" class="grid min-w-0 gap-1.5 font-medium">Empresa
            <select :value="company" class="ds-input w-full min-w-0 font-normal" @change="changeCompany">
                <option v-for="item in companies" :key="item.id" :value="item.id">{{ item.name }}</option>
            </select>
        </label>
    </header>
    <section v-if="!company || !Object.keys(modules).length" class="ds-panel">
        <h2 class="ds-title">{{ company ? 'Sin módulos disponibles' : 'Sin empresas disponibles' }}</h2>
        <p class="ds-description">{{ company ? 'Se necesita permiso de consulta para el módulo de origen y la empresa seleccionada.' : 'Las plantillas requieren una empresa registrada en Organización.' }}</p>
    </section>
    <div v-else class="grid gap-5">
        <Preview v-if="preview && previewTemplate" :key="preview.id + preview.revision + preview.reverted_at" :plan="preview" :mapping="previewTemplate" :positions :staffed :company />
        <div class="grid items-start gap-5" :class="canImport && 'xl:grid-cols-2'">
            <section v-if="canImport || templates.length" class="ds-panel grid gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="ds-title">Matriz de acciones</h2>
                    <TButton v-if="canImport" variant="secondary" size="sm" @click="editor = !editor">
                        <template #icon><Plus /></template>{{ editor ? 'Cerrar editor' : 'Nueva plantilla' }}
                    </TButton>
                </div>
                <p v-if="archivedTemplates" class="text-muted">Las plantillas que usaban cuentas y sus cargas quedaron archivadas. Usa una plantilla nueva con el nombre del cargo responsable.</p>
                <PositionHint v-if="canImport && !positions.length" :positions :staffed/>
                <p v-if="!templates.length" class="text-muted">Crea una plantilla para relacionar tus columnas con los campos del grupo.</p>
                <template v-else>
                    <label class="grid min-w-0 gap-1.5 font-medium">Plantilla de la empresa
                        <select :value="mapping.id" class="ds-input w-full min-w-0 font-normal" @change="selected = Number(($event.target as HTMLSelectElement).value)">
                            <option v-for="item in templates" :key="item.id" :value="item.id">{{ item.name }}</option>
                        </select>
                    </label>
                    <p class="text-xs leading-5 text-muted">{{ mapping.columns.map(col => col.header).join(' · ') }}</p>
                    <a class="inline-flex items-center gap-2 font-semibold text-brand" :href="companyUrl + '/exportar/actions?blank=1&template=' + mapping.id">
                        <Download :size="16" aria-hidden="true" />Descargar plantilla vacía
                    </a>
                    <form v-if="canImport" class="grid gap-4 border-t border-line pt-4" @submit.prevent="send(false)">
                        <label class="grid min-w-0 gap-2 font-medium">Libro de acciones
                            <input ref="actionFile" type="file" accept=".xlsx" required class="min-w-0 max-w-full text-sm file:mr-3 file:rounded-lg file:bg-soft file:p-2" @change="upload.file = file($event)">
                        </label>
                        <p class="text-xs leading-5 text-muted">Una hoja XLSX de hasta 2 MB y 1000 filas. Usa fechas AAAA-MM-DD y el nombre exacto del cargo responsable. Los orígenes disponibles son risk, incident, finding y topic.</p>
                        <details v-if="positions.length" class="text-sm">
                            <summary class="font-medium text-brand">Consultar cargos</summary>
                            <ul class="mt-2 max-h-44 overflow-auto">
                                <li v-for="position in positions" :key="position.id">{{ position.name }}
                                    <span v-if="!staffed[company]?.includes(position.id)" class="text-muted"> · Sin titular vigente</span>
                                </li>
                            </ul>
                        </details>
                        <TButton type="submit" class="justify-self-start" :loading="upload.processing" :disabled="!upload.file || !positions.length">
                            <template #icon><Upload /></template>Revisar archivo
                        </TButton>
                    </form>
                </template>
            </section>
            <section class="ds-panel grid gap-4">
                <h2 class="ds-title">Exportar información</h2>
                <label class="grid min-w-0 gap-1.5 font-medium">Módulo
                    <select v-model="module" class="ds-input w-full min-w-0 font-normal">
                        <option v-for="(title, key) in modules" :key="key" :value="key">{{ title }}</option>
                    </select>
                </label>
                <p v-if="module === 'actions'" class="text-muted">{{ mapping ? 'Se usará la plantilla ' + mapping.name + '.' : 'Se usarán las columnas predeterminadas.' }}</p>
                <a :href="exportUrl" class="inline-flex min-h-10 items-center gap-2 justify-self-start rounded-lg bg-brand px-4 py-2 font-semibold text-white hover:bg-brand-hover">
                    <Download :size="16" aria-hidden="true" />Descargar Excel
                </a>
                <form v-if="canBenchmark" class="grid gap-4 border-t border-line pt-4" @submit.prevent="send(true)">
                    <h3 class="font-bold">Importar CIS Benchmarks</h3>
                    <a class="font-semibold text-brand" :href="companyUrl + '/exportar/benchmarks?blank=1'">Descargar plantilla de pruebas</a>
                    <label class="grid min-w-0 gap-2 font-medium">Resultados de pruebas
                        <input ref="benchmarkFile" type="file" required accept=".xlsx" class="min-w-0 max-w-full text-sm file:mr-3 file:rounded-lg file:bg-soft file:p-2" @change="benchmark.file = file($event)">
                    </label>
                    <p class="text-xs leading-5 text-muted">Resultados admitidos en la columna result · pass, fail, exception o untested. Al importar se validan todas las filas antes de guardarlas.</p>
                    <TButton type="submit" class="justify-self-start" :loading="benchmark.processing" :disabled="!benchmark.file">
                        <template #icon><FileSpreadsheet /></template>Validar e importar
                    </TButton>
                </form>
            </section>
        </div>
        <MappingEditor v-if="canImport && (editor || !templates.length)" :company="company" :fields="fields" @saved="editor = false; selected = undefined" />
        <section v-if="canImport" class="ds-panel">
            <h2 class="ds-title mb-3">Mis cargas de acciones</h2>
            <p v-if="!batches.length" class="text-muted">Aquí podrás retomar cada revisión y consultar sus resultados.</p>
            <ul class="divide-y divide-line">
                <li v-for="item in batches" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <Link :href="'/intercambio?batch=' + item.id" class="font-semibold text-brand">Carga #{{ item.id }} · {{ templates.find(t => t.id === item.template_id)?.name }}</Link>
                    <span class="text-xs text-muted">{{ new Date(item.created_at).toLocaleString('es-CL') }}</span>
                    <TStatus v-if="item.reverted_at" tone="neutral">Reversión registrada</TStatus>
                </li>
            </ul>
        </section>
    </div>
</template>
