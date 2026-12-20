<script setup lang="ts">
import { ref, onScopeDispose } from 'vue'
import { Download, FileText, FileDown } from 'lucide-vue-next'
import MarkdownPreview from './MarkdownPreview.vue'
import TButton from '../../Design/TButton.vue'
import { useDocumentText } from './documentText'

const props = defineProps<{ id: number }>()
const { value: source, pending, failed, retry } = useDocumentText(() => props.id)
const error = ref('')
const exporting = ref('')
const controller = new AbortController()
onScopeDispose(() => controller.abort())

async function download(format: string) {
    if (exporting.value) return
    error.value = ''
    exporting.value = format
    try {
        const response = await fetch('/evidencias/versiones/' + props.id + '/exportar/' + format, {
            signal: controller.signal, cache: 'no-store', redirect: 'error', headers: { Accept: 'application/json' },
        })
        const name = response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1]
        if (!response.ok || !name?.endsWith('.' + format)) {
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
        <div class="flex flex-wrap items-center gap-3">
            <a class="mr-auto" :href="'/evidencias/versiones/'+id"><Download :size="16" aria-hidden="true"/>Descargar Markdown</a>
            <TButton variant="secondary" size="sm" :loading="exporting==='docx'" :disabled="!!exporting" @click="download('docx')">
                <template #icon><FileText/></template>Exportar Word
            </TButton>
            <TButton variant="secondary" size="sm" :loading="exporting==='pdf'" :disabled="!!exporting" @click="download('pdf')">
                <template #icon><FileDown/></template>Exportar PDF
            </TButton>
        </div>
        <p v-if="error" class="text-danger" role="alert">{{error}}</p>
        <p v-if="pending" role="status">Abriendo la versión…</p>
        <div v-else-if="failed" class="rounded-lg bg-soft p-4" role="alert">
            No se pudo abrir esta versión. Comprueba tu acceso y la vigencia.
            <TButton size="sm" variant="ghost" @click="retry">Reintentar</TButton>
        </div>
        <div v-else class="min-w-0 rounded-xl border border-line bg-white px-5 py-6 sm:px-10">
            <MarkdownPreview :source/>
            <slot/>
        </div>
    </div>
</template>
