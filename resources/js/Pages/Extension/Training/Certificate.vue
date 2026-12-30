<script setup lang="ts">
import { computed, ref, shallowRef, watch } from 'vue'
import { Award, CheckCircle2, ChevronDown, CircleAlert, Download, FileSearch, Fingerprint } from 'lucide-vue-next'
import HashValue from '../../Compliance/Documents/HashValue.vue'
import { shortDate } from '../shared/types'
import type { Entry } from './program'
import { checkCertificate } from './certificate'

const props = defineProps<{ courseId: number; entry: Entry }>()
const assignment = computed(() => '/capacitacion/' + props.courseId + '/asignaciones/' + props.entry.id)
const open = ref(false)
const file = shallowRef<File>()
const result = shallowRef<Awaited<ReturnType<typeof checkCertificate>>>()
const error = ref('')

function selectFile(event: Event) {
    const input = event.target as HTMLInputElement
    file.value = input.files?.[0]
    input.value = ''
}

watch([open, file, assignment], async ([visible, selected, path], _, cleanup) => {
    result.value = undefined
    error.value = ''
    if (!visible) {
        file.value = undefined
        return
    }
    const controller = new AbortController()
    cleanup(() => controller.abort())
    try {
        const response = await checkCertificate(path, selected, controller.signal)
        if (!controller.signal.aborted) result.value = response
    } catch (reason) {
        if (!controller.signal.aborted) error.value = reason instanceof Error && !(reason instanceof TypeError)
            ? reason.message : 'No se pudo consultar el certificado. Comprueba tu conexión y vuelve a intentarlo.'
    }
})
</script>

<template>
    <div class="min-w-0 rounded-xl border border-line bg-soft text-sm">
        <a :href="assignment + '/certificado.pdf'" class="group/pdf flex flex-wrap items-center justify-between gap-3 rounded-t-xl bg-success-soft p-4 focus-visible:outline-2">
            <span class="flex min-w-0 items-center gap-3">
                <Award :size="28" class="shrink-0 text-success" aria-hidden="true" />
                <span class="grid min-w-0 gap-1">
                    <strong class="text-base text-success">Certificado de finalización</strong>
                    <span class="wrap-anywhere">CAP-{{ courseId }}-{{ entry.id }}<span v-if="entry.passed_at"> · {{ shortDate(entry.passed_at) }}</span></span>
                    <span class="sr-only">de {{ entry.participant }}</span>
                </span>
            </span>
            <span class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2 font-semibold text-on-brand group-hover/pdf:bg-brand-hover max-sm:w-full">
                <Download :size="18" aria-hidden="true" /> Descargar certificado PDF
            </span>
        </a>
        <button type="button" class="flex min-h-11 w-full items-center gap-2 rounded-b-xl px-4 py-2 font-semibold text-brand hover:underline"
            :aria-expanded="open" @click="open = !open">
            <Fingerprint :size="18" aria-hidden="true" /> Validar certificado
            <ChevronDown :size="16" class="ml-auto" :class="open && 'rotate-180'" aria-hidden="true" />
        </button>
        <div v-if="open" class="grid min-w-0 gap-3 border-t border-line p-4">
            <p>Compara la huella impresa con la de los datos actuales. Para comprobar el archivo completo, selecciona el PDF. Solo se envía su huella SHA-256.</p>
            <HashValue v-if="result" label="SHA-256 de los datos del certificado" :value="result.content" />
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-line px-3 py-2 font-semibold hover:bg-selected focus-within:outline-2">
                    <FileSearch :size="18" class="shrink-0" aria-hidden="true" /> Seleccionar PDF para validar
                    <input class="sr-only" type="file" accept="application/pdf,.pdf" @change="selectFile" />
                </label>
                <span v-if="file" class="wrap-anywhere text-muted">{{ file.name }}</span>
            </div>
            <div role="status" aria-live="polite">
                <p v-if="error" class="text-danger">{{ error }}</p>
                <p v-else-if="!result">Comprobando el certificado…</p>
                <template v-else-if="result.digest">
                    <HashValue label="SHA-256 del PDF seleccionado" :value="result.digest" />
                    <p v-if="result.matches" class="mt-2 flex items-center gap-2 font-semibold text-success">
                        <CheckCircle2 :size="18" class="shrink-0" aria-hidden="true" /> El PDF coincide con una emisión de este certificado.
                    </p>
                    <p v-else class="mt-2 flex items-start gap-2 text-danger">
                        <CircleAlert :size="18" class="shrink-0" aria-hidden="true" /> El PDF no coincide con ninguna emisión registrada para este certificado. Si es una copia antigua, descarga una nueva.
                    </p>
                </template>
            </div>
        </div>
    </div>
</template>
