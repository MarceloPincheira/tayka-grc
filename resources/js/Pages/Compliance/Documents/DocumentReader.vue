<script setup lang="ts">
import { ref, onScopeDispose, watch } from 'vue'
import { Download, FileText, FileDown } from 'lucide-vue-next'
import MarkdownPreview from '../Editor/MarkdownPreview.vue'
import TButton from '../../../Design/TButton.vue'
import { useDocumentText } from './documentText'

const props = defineProps<{ id: number }>()
const emit = defineEmits<{ title: [name: string] }>()
const { preview, pending, failed, unsupported, retry } = useDocumentText(() => props.id)
watch(preview, file => emit('title', file ? file.title + ' · v' + file.number : ''))
const error = ref('')
const exporting = ref('')
const includeSource = ref(false)
const controller = new AbortController()
onScopeDispose(() => controller.abort())

async function download(format: 'docx' | 'pdf') {
    if (exporting.value) return
    error.value = ''
    exporting.value = format
    const bundle = includeSource.value
    try {
        const response = await fetch('/evidencias/versiones/' + props.id + '/exportar/' + format + (bundle ? '?markdown=1' : ''), {
            signal: controller.signal, cache: 'no-store', redirect: 'error', headers: { Accept: 'application/json' },
        })
        const name = response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1]
        if (!response.ok || !name?.endsWith(bundle ? '-' + format + '.zip' : '.' + format)) {
            error.value = response.status === 422 ? 'Documento demasiado complejo para este formato. Descarga el Markdown.'
                : response.status === 429 ? 'Se alcanzó el límite de exportaciones. Espera un minuto para reintentar.'
                : 'No se pudo exportar esta versión. Actualiza la página y comprueba tu acceso.'
            return
        }
        const link = document.createElement('a')
        link.href = URL.createObjectURL(await response.blob())
        link.download = name
        link.click()
        setTimeout(() => URL.revokeObjectURL(link.href), 30000)
    } catch {
        error.value = 'No se completó la descarga. Comprueba tu conexión y vuelve a intentarlo.'
    } finally {
        exporting.value = ''
    }
}
</script>
<template>
    <div class="grid min-w-0 gap-4">
        <div v-if="preview || unsupported" class="flex flex-wrap items-center gap-3">
            <a class="mr-auto inline-flex items-center gap-1.5 font-semibold text-brand hover:underline" :href="'/evidencias/versiones/'+id">
                <Download :size="16" aria-hidden="true"/>{{preview?.mime==='text/markdown'?'Descargar Markdown':'Descargar original'}}
            </a>
            <template v-if="preview?.mime==='text/markdown'">
                <TButton variant="secondary" size="sm" :loading="exporting==='docx'" :disabled="!!exporting" @click="download('docx')">
                    <template #icon><FileText/></template>Exportar Word
                </TButton>
                <TButton variant="secondary" size="sm" :loading="exporting==='pdf'" :disabled="!!exporting" @click="download('pdf')">
                    <template #icon><FileDown/></template>Exportar PDF
                </TButton>
                <div class="flex w-full flex-wrap items-center justify-between gap-2 text-sm">
                    <span class="text-muted">Se conserva una copia de cada formato exportado en el estado actual de la versión.</span>
                    <label class="inline-flex items-center gap-2">
                        <input v-model="includeSource" type="checkbox" :disabled="!!exporting">
                        Incluir el Markdown original en un ZIP
                    </label>
                </div>
            </template>
        </div>
        <p v-if="error" class="text-danger" role="alert">{{error}}</p>
        <p v-if="pending" role="status">Abriendo la versión…</p>
        <div v-else-if="failed" class="rounded-lg bg-soft p-4" role="alert">
            <p v-if="unsupported">El formato, el tamaño o la codificación de este archivo impiden leerlo en línea.</p>
            <p v-else>No se pudo abrir esta versión. Comprueba tu acceso y la vigencia.</p>
            <TButton size="sm" variant="ghost" @click="retry">Reintentar</TButton>
        </div>
        <div v-else-if="preview" class="min-w-0 rounded-xl border border-line bg-white px-5 py-6 sm:px-10">
            <MarkdownPreview v-if="preview.mime==='text/markdown'" :source="preview.content"/>
            <pre v-else class="whitespace-pre-wrap font-sans text-base leading-7 [overflow-wrap:anywhere]">{{preview.content}}</pre>
            <slot/>
        </div>
    </div>
</template>
