<script setup lang="ts">
import { Download } from 'lucide-vue-next'

const props = withDefaults(defineProps<{
    url: string
    logo?: boolean
    designed?: boolean
    transcription?: boolean
    allowDownload?: boolean
    allowExport?: boolean
}>(), { allowDownload: true, allowExport: true })
const emit = defineEmits<{ portable: [url: string] }>()

function portable(event: MouseEvent) {
    if (props.transcription || !(props.logo || props.designed) || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return
    event.preventDefault()
    emit('portable', (event.currentTarget as HTMLAnchorElement).href)
}
</script>

<template>
    <div v-if="allowDownload || allowExport" class="flex min-w-0 flex-wrap items-center gap-3">
        <div v-if="allowDownload" class="mr-auto flex flex-wrap items-center gap-x-4 gap-y-2">
            <a class="inline-flex items-center gap-1.5 font-semibold text-brand hover:underline" :href="designed ? url + '?plantilla=1' : logo ? url + '?logo=1' : url" @click="portable">
                <Download :size="16" aria-hidden="true"/>{{ designed ? 'Markdown con plantilla' : logo ? 'Descargar Markdown con logo' : 'Descargar Markdown' }}
            </a>
            <a v-if="logo || designed" :href="url" class="text-sm font-semibold text-brand hover:underline">
                {{ transcription ? 'Markdown sin logo' : 'Markdown original' }}
            </a>
        </div>
        <slot v-if="allowExport"/>
        <p v-if="allowDownload && (logo || designed)" class="w-full text-sm text-muted">
            <template v-if="allowExport && !transcription && !designed">Word incluye el logo de la organización. </template>
            <template v-if="allowExport && designed">Para conservar la paginación, descarga Word o PDF. </template>
            Algunos lectores de Markdown ocultan las imágenes integradas.
        </p>
    </div>
</template>
