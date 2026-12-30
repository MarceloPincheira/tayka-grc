<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { ChevronDown, Fingerprint } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import HashValue from './HashValue.vue'
import { useDocumentHashes, type DocumentHashes, type IssuedFile } from './documentHashes'

const props = defineProps<{
    id: number
    download?: { issue: number; bundle: boolean } | { markdown: string }
}>()
const emit = defineEmits<{ loaded: [data: DocumentHashes | undefined] }>()
const { data, failed, reload } = useDocumentHashes(() => props.id)
const panel = ref<HTMLDetailsElement>()
const session = ref('')
const lastIssue = computed(() => props.download && 'issue' in props.download ? props.download : undefined)
const issued = computed(() => data.value?.issues ?? [])
const date = new Intl.DateTimeFormat('es-CL', {
    day: '2-digit', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
})
const sourceName = computed(() => {
    switch (data.value?.mime) {
        case 'text/markdown': return 'Markdown original'
        case 'application/pdf': return 'PDF original'
        case 'application/vnd.openxmlformats-officedocument.wordprocessingml.document': return 'Word original'
        case 'text/plain': return 'Texto original'
        default: return 'Archivo original'
    }
})
function describe(file: IssuedFile) {
    const format = file.format === 'docx' ? 'Word' : 'PDF'
    const inside = lastIssue.value?.issue === file.id && lastIssue.value.bundle
    return [inside ? format + ' dentro del ZIP' : format, date.format(new Date(file.issued_at)), '#' + file.id].join(' · ')
}

watch(data, value => emit('loaded', value), { flush: 'sync' })
watch(() => props.id, () => { session.value = '' })
watch(failed, value => { if (value) session.value = '' })
watch(() => props.download, file => {
    if (!file) return
    if ('markdown' in file) session.value = file.markdown
    if (panel.value) panel.value.open = true
    reload()
})
</script>

<template>
    <details ref="panel" class="group/hashes min-w-0 rounded-xl border border-line bg-soft text-ink">
        <summary class="flex cursor-pointer list-none flex-wrap items-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold [&::-webkit-details-marker]:hidden">
            <Fingerprint class="text-brand" :size="17" aria-hidden="true"/>
            Huellas SHA-256
            <span v-if="data" class="text-xs font-normal text-muted">v{{ data.number }}</span>
            <ChevronDown class="ml-auto text-muted group-open/hashes:rotate-180" :size="16" aria-hidden="true"/>
        </summary>
        <div class="mx-4 grid min-w-0 grid-cols-1 gap-3 border-t border-line pb-4 pt-2">
            <div v-if="failed" class="flex flex-wrap items-center justify-between gap-2">
                <p role="alert" class="text-sm text-danger">No se pudieron consultar las huellas. Comprueba tu acceso.</p>
                <TButton size="sm" variant="secondary" @click="reload">Reintentar consulta</TButton>
            </div>
            <p v-else-if="!data" role="status" class="text-sm text-muted">Consultando huellas…</p>
            <template v-else>
                <HashValue label="Hash del contenido" :detail="sourceName" :value="data.sha256"/>
                <p v-if="!session && !issued.length" class="text-xs text-muted">Sin archivos emitidos</p>
                <template v-else>
                    <p class="border-t border-line pt-3 text-xs leading-5 text-muted">
                        Para verificar una descarga, compara su SHA-256 con el del archivo y formato correspondientes.
                    </p>
                    <HashValue v-if="session" label="Hash del archivo emitido" detail="Markdown · Esta sesión" :value="session"/>
                    <div v-for="file in issued" :key="file.id" class="min-w-0 rounded-lg border border-line bg-white px-3 pb-2 pt-1"
                        :class="{ 'border-l-4 border-l-brand': lastIssue?.issue === file.id }">
                        <p v-if="lastIssue?.issue === file.id" role="status" class="pt-1 text-xs font-semibold text-brand">Última descarga</p>
                        <HashValue label="Hash del archivo emitido" :detail="describe(file)" :value="file.sha256"/>
                    </div>
                </template>
            </template>
        </div>
    </details>
</template>
