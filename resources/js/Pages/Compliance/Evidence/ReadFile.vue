<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowLeft, ArrowUpRight, CheckCheck, ChevronLeft, ChevronRight, Download, RefreshCw, ScanText } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import PageTitle from '../../Workspace/Shared/PageTitle.vue'
import { readingView, type EvidenceFile } from './fileReading'

const props = defineProps<EvidenceFile>()
const view = computed(() => readingView(props))
const busy = ref<'review' | 'reprocess' | 'refresh'>()
const error = ref('')

function operate(action: 'review' | 'reprocess' | 'refresh') {
    if (busy.value) return
    const url = action === 'refresh' ? null : view.value[action]
    if (!url && action !== 'refresh') return
    error.value = ''
    busy.value = action
    function failed() {
        error.value = 'No se pudo completar la operación. Actualiza la lectura antes de volver a intentarlo.'
        return false
    }
    const options = {
        onHttpException: failed,
        onNetworkError: failed,
        onError: failed,
        onFinish: () => { busy.value = undefined },
    }
    if (url) {
        router.post(url, action === 'review' ? { revision: props.revision } : {}, { ...options, preserveScroll: true })
    } else {
        router.reload(options)
    }
}
</script>

<template>
    <PageTitle title="Lectura de evidencia" :description="[control, period].filter(Boolean).join(' · ')">
        <Link :href="view.request" class="ds-touch-target inline-flex items-center gap-2 font-semibold text-brand hover:underline">
            <ArrowLeft :size="16" aria-hidden="true" />Volver a la solicitud
        </Link>
    </PageTitle>

    <section class="ds-panel grid gap-5 wrap-anywhere" aria-labelledby="file-title">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 id="file-title" class="ds-title">{{ name }}</h2>
                <p class="ds-description">Estado de la evidencia · {{ status }}</p>
            </div>
            <a v-if="view.pdf || view.image" :href="view.original" target="_blank" rel="noopener noreferrer"
                class="ds-touch-target inline-flex items-center gap-2 font-semibold text-brand hover:underline">
                Abrir original<span class="sr-only"> en una pestaña nueva</span>
                <ArrowUpRight :size="17" aria-hidden="true" />
            </a>
            <a v-else :href="view.original" class="ds-touch-target inline-flex items-center gap-2 font-semibold text-brand hover:underline">
                <Download :size="17" aria-hidden="true" />Descargar original
            </a>
        </div>

        <div v-if="processing !== 'ready' || error" class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-soft p-4">
            <p v-if="error" role="alert" class="text-danger">{{ error }}</p>
            <p v-else-if="processing === 'failed'" role="alert" class="text-danger">
                No se pudo completar la extracción. {{ text ? 'Se muestra la última lectura disponible.' : 'Consulta el original.' }}
            </p>
            <p v-else-if="processing === 'pending'" role="status">
                Extracción en curso. Actualiza la lectura en unos instantes.
                <span v-if="text">Se muestra la lectura anterior.</span>
            </p>
            <p v-else role="status">Todavía no se ha extraído el texto de este archivo.</p>
            <TButton variant="secondary" :loading="busy === 'refresh'" :disabled="!!busy" @click="operate('refresh')">
                <template #icon><RefreshCw /></template>Actualizar lectura
            </TButton>
        </div>

        <div v-if="text || view.image" class="grid min-w-0 grid-cols-1 gap-4" :class="{ 'lg:grid-cols-2': view.image && text }">
            <figure v-if="view.image" class="min-w-0">
                <figcaption class="mb-3 font-semibold">Imagen original</figcaption>
                <img :src="view.original" :alt="'Imagen de la evidencia ' + name" class="mx-auto h-auto max-w-full rounded-lg border border-line" />
            </figure>
            <article v-if="text" class="min-w-0" aria-labelledby="reading-title">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h3 id="reading-title" class="inline-flex items-center gap-2 font-semibold">
                        <ScanText :size="18" aria-hidden="true" />
                        {{ method === 'ocr' ? 'Texto reconocido por OCR' : 'Texto del archivo' }}
                    </h3>
                    <nav v-if="view.counter" aria-label="Páginas de la lectura"
                        class="flex flex-wrap items-center gap-2 text-sm">
                        <Link v-if="view.previous" :href="view.previous" preserve-scroll
                            class="ds-touch-target inline-flex items-center gap-1 font-semibold text-brand hover:underline">
                            <ChevronLeft :size="16" aria-hidden="true" />Anterior
                        </Link>
                        <span class="text-muted" aria-live="polite">{{ view.counter }}</span>
                        <Link v-if="view.next" :href="view.next" preserve-scroll
                            class="ds-touch-target inline-flex items-center gap-1 font-semibold text-brand hover:underline">
                            Siguiente<ChevronRight :size="16" aria-hidden="true" />
                        </Link>
                    </nav>
                </div>
                <div class="rounded-lg border border-line bg-soft p-4 leading-relaxed whitespace-pre-wrap wrap-anywhere">{{ text }}</div>
            </article>
        </div>

        <div class="grid gap-3 border-t border-line pt-4">
            <div class="flex flex-wrap items-center gap-3" role="status">
                <h3 class="font-semibold">Revisión de la lectura<span v-if="revision"> · {{ revision }}</span></h3>
                <TStatus v-if="reviewed" tone="success">Lectura revisada</TStatus>
                <TStatus v-else-if="text" tone="warning">Por revisar</TStatus>
            </div>
            <p class="text-sm leading-relaxed text-muted">
                <span v-if="view.review">Compara el texto de todas las páginas con el original antes de marcar la lectura como revisada. </span>
                Revisar la lectura no aprueba la evidencia ni cambia el cumplimiento del control.
            </p>
            <div v-if="view.review || view.reprocess" class="flex flex-wrap gap-3">
                <TButton v-if="view.review" :loading="busy === 'review'" :disabled="!!busy" @click="operate('review')">
                    <template #icon><CheckCheck /></template>Marcar lectura como revisada
                </TButton>
                <TButton v-if="view.reprocess" variant="secondary" :loading="busy === 'reprocess'" :disabled="!!busy" @click="operate('reprocess')">
                    <template #icon><RefreshCw /></template>Reprocesar
                </TButton>
            </div>
        </div>
    </section>
</template>
