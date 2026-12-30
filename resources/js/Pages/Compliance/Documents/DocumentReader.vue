<script setup lang="ts">
import { defineAsyncComponent, ref, onScopeDispose, watch } from 'vue'
import { Download, FileText, FileDown } from 'lucide-vue-next'
import MarkdownPreview from '../Editor/MarkdownPreview.vue'
import TButton from '../../../Design/TButton.vue'
import MarkdownDownloads from './MarkdownDownloads.vue'
import DocumentHashes from './DocumentHashes.vue'
import DocumentViewport from './DocumentViewport.vue'
import { isSha256, rowsWithHashes, type DocumentHashes as Hashes } from './documentHashes'
import { useDocumentText } from './documentText'

const TemplatePage = defineAsyncComponent(() => import('../Templates/TemplatePage.vue'))
const props = withDefaults(defineProps<{
    id: number
    collapsible?: boolean
    startExpanded?: boolean
    allowDownload?: boolean
    allowExport?: boolean
}>(), { allowDownload: true, allowExport: true })
const emit = defineEmits<{ title: [name: string] }>()
const { preview, previewLayout, pending, failed, unsupported, retry } = useDocumentText(() => props.id)
watch(preview, file => emit('title', file
    ? [file.title, 'v' + file.number, file.sgsi_group_name].filter(Boolean).join(' · ')
    : ''))
const error = ref('')
const exporting = ref('')
const includeSource = ref(false)
const controller = new AbortController()
const pdf = ref('')
const hashes = ref<Hashes>()
const lastDownload = ref<{ issue: number; bundle: boolean } | { markdown: string }>()
function closePdf() {
    if (pdf.value) URL.revokeObjectURL(pdf.value)
    pdf.value = ''
}
watch(() => props.allowExport, allowed => {
    if (!allowed) closePdf()
})
watch(() => props.allowDownload, allowed => {
    if (!allowed) includeSource.value = false
})
watch(() => props.id, () => {
    includeSource.value = false
    closePdf()
    hashes.value = undefined
    lastDownload.value = undefined
    error.value = ''
})
onScopeDispose(() => {
    controller.abort()
    closePdf()
})
async function showPdf() {
    if (pdf.value || !props.allowExport) return closePdf()
    const version = props.id
    error.value = ''
    exporting.value = 'preview'
    try {
        const response = await fetch('/evidencias/versiones/'+version+'/exportar/pdf?vista=1',{
            signal:controller.signal,cache:'no-store',redirect:'error',headers:{Accept:'application/json'},
        })
        if (!response.ok || !response.headers.get('content-type')?.startsWith('application/pdf')) throw Error()
        const blob = await response.blob()
        if (!controller.signal.aborted && props.id === version && props.allowExport) pdf.value = URL.createObjectURL(blob)
    } catch {
        error.value = 'No se pudo generar la vista de impresión. Comprueba el acceso y vuelve a intentarlo.'
    } finally {
        exporting.value = ''
    }
}

async function download(format: 'docx' | 'pdf' | 'md', markdownUrl?: string) {
    if (exporting.value || !(format === 'md' ? props.allowDownload : props.allowExport)) return
    error.value = ''
    exporting.value = format
    const version = props.id
    const bundle = format !== 'md' && props.allowDownload && includeSource.value
    const url = markdownUrl ?? '/evidencias/versiones/' + version + '/exportar/' + format + (bundle ? '?markdown=1' : '')
    try {
        const response = await fetch(url, {
            signal: controller.signal, cache: 'no-store', redirect: 'error', headers: { Accept: 'application/json' },
        })
        if (version !== props.id) return
        const name = response.headers.get('Content-Disposition')?.match(/filename="?([^";]+)"?/)?.[1]
        if (!response.ok || !name?.endsWith(bundle ? '-' + format + '.zip' : '.' + format)) {
            error.value = response.status === 422 ? 'Documento demasiado complejo para este formato. Descarga el Markdown.'
                : response.status === 429 ? 'Se alcanzó el límite de exportaciones. Espera un minuto para reintentar.'
                : response.status === 409 ? 'No se pudo verificar el archivo o la versión cambió. Actualiza la ficha.'
                : 'No se pudo exportar esta versión. Actualiza la página y comprueba tu acceso.'
            return
        }
        const blob = await response.blob()
        if (controller.signal.aborted || version !== props.id) return
        const link = document.createElement('a')
        link.href = URL.createObjectURL(blob)
        link.download = name
        link.click()
        setTimeout(() => URL.revokeObjectURL(link.href), 30000)
        const markdown = response.headers.get('X-Document-SHA256')
        const issue = Number(response.headers.get('X-Document-Issue-Id'))
        if (format === 'md' && isSha256(markdown)) lastDownload.value = { markdown }
        else if (format !== 'md' && Number.isInteger(issue) && issue > 0) lastDownload.value = { issue, bundle }
        else error.value = 'Archivo descargado. No se recibió su referencia de integridad.'
    } catch {
        if (version === props.id) error.value = 'No se completó la descarga. Comprueba tu conexión y vuelve a intentarlo.'
    } finally {
        exporting.value = ''
    }
}
</script>
<template>
    <div class="grid min-w-0 gap-4">
        <div v-if="preview?.mime==='text/markdown'" class="grid min-w-0 gap-3">
            <MarkdownDownloads :allow-download="allowDownload" :allow-export="allowExport" :url="'/evidencias/versiones/'+id" :logo="preview.logo_available" :designed="!!preview.template" @portable="download('md', $event)">
                <TButton variant="secondary" size="sm" :loading="exporting==='docx'" :disabled="!!exporting" @click="download('docx')">
                    <template #icon><FileText/></template>Exportar Word
                </TButton>
                <TButton variant="secondary" size="sm" :loading="exporting==='pdf'" :disabled="!!exporting" @click="download('pdf')">
                    <template #icon><FileDown/></template>Exportar PDF
                </TButton>
            </MarkdownDownloads>
            <div v-if="preview.template && allowExport" class="flex flex-wrap items-center gap-2 rounded-lg bg-soft p-3">
                <span class="mr-auto text-sm font-semibold">{{preview.template.name}} · Revisión {{preview.template.revision}}<span v-if="!pdf" class="block text-xs font-normal text-muted">Vista continua · Consulta la paginación en el PDF</span></span>
                <a v-if="pdf" :href="pdf" target="_blank" rel="noopener" class="text-sm font-semibold text-brand">Abrir PDF</a>
                <TButton variant="secondary" size="sm" :loading="exporting==='preview'" :disabled="!!exporting" @click="showPdf">
                    {{ pdf ? 'Volver a la lectura' : 'Vista previa PDF' }}
                </TButton>
            </div>
            <div v-if="allowExport" class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <span class="text-muted">Se conserva una copia de cada formato exportado en el estado actual de la versión.</span>
                <label v-if="allowDownload" class="inline-flex items-center gap-2">
                    <input v-model="includeSource" type="checkbox" :disabled="!!exporting">
                    Incluir el Markdown original en un ZIP
                </label>
            </div>
        </div>
        <a v-else-if="allowDownload && (preview || unsupported)" class="mr-auto inline-flex items-center gap-1.5 font-semibold text-brand hover:underline" :href="'/evidencias/versiones/'+id">
            <Download :size="16" aria-hidden="true"/>Descargar original
        </a>
        <p v-if="error" class="text-danger" role="alert">{{error}}</p>
        <DocumentHashes v-if="preview || unsupported" :key="id" :id :download="lastDownload" @loaded="hashes=$event"/>
        <p v-if="pending" role="status">Abriendo la versión…</p>
        <div v-else-if="failed" class="rounded-lg bg-soft p-4" role="alert">
            <p v-if="unsupported">El formato, el tamaño o la codificación de este archivo impiden leerlo en línea.</p>
            <p v-else>No se pudo abrir esta versión. Comprueba tu acceso y la vigencia.</p>
            <TButton size="sm" variant="ghost" @click="retry">Reintentar</TButton>
        </div>
        <template v-else-if="preview">
            <DocumentViewport :collapsible :start-expanded :padded="!pdf && !(preview.template && preview.editor_json)"
                v-slot="{ constrained }">
                <iframe v-if="pdf" title="Vista previa de impresión" class="block w-full rounded-xl"
                    :data-paper-orientation="preview.template?.layout.orientation"
                    :class="constrained ? 'h-[calc(var(--reader-height,45dvh)-2px)]' : 'h-[var(--reader-height,60dvh)]'" :src="pdf"/>
                <TemplatePage v-else-if="previewLayout && preview.editor_json" :model-value="preview.editor_json" :layout="previewLayout"
                    :fields="{...preview.fields,'documento.titulo':preview.title,'pagina.actual':'…','pagina.total':'…'}"
                    :version-rows="rowsWithHashes(preview.version_rows ?? [], hashes)" confirmed
                    :logo="preview.logo_url" label="Contenido del documento" read-only/>
                <MarkdownPreview v-else-if="preview.mime==='text/markdown'" :source="preview.content"/>
                <pre v-else class="whitespace-pre-wrap font-sans text-base leading-7 [overflow-wrap:anywhere]">{{preview.content}}</pre>
            </DocumentViewport>
            <slot/>
        </template>
    </div>
</template>
