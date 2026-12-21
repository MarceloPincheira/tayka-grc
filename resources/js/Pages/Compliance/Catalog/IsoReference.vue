<script setup lang="ts">
import { ref, useId, watch } from 'vue'
import { BookOpen } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import IsoText from './IsoText.vue'
import type { IsoReference } from '../types'

const props = defineProps<{ editionId:number; toggleLabel?:string; asOf?:string }>()
const id = useId()
const panel = ref<HTMLElement>()
const expanded = ref(!props.toggleLabel)
const reference = ref<IsoReference>()
const error = ref('')
const retry = ref(0)
const pages = (start:number, end:number|null) => end && end !== start
    ? 'Páginas '+start+'–'+end+' del PDF' : 'Página '+start+' del PDF'
function backToDecision() {
    expanded.value = false
    panel.value?.querySelector('button')?.focus()
}

watch([expanded, () => props.editionId, () => props.asOf, retry], async ([visible, editionId, asOf], _, onCleanup) => {
    reference.value = undefined
    error.value = ''
    if (!visible) return
    const request = new AbortController()
    onCleanup(() => request.abort())
    try {
        const query = asOf ? '?date='+encodeURIComponent(asOf) : ''
        const response = await fetch('/controles/referencias/'+editionId+query, {
            headers: { Accept:'application/json' }, cache:'no-store', signal:request.signal,
        })
        if (request.signal.aborted) return
        if (!response.ok) {
            if (response.status === 401 || response.status === 403 || response.status === 404) {
                error.value = 'La referencia no está disponible. Comprueba tu sesión y tus permisos.'
                return
            }
            throw new Error()
        }
        const data:IsoReference = await response.json()
        if (!request.signal.aborted) reference.value = data
    } catch {
        if (!request.signal.aborted) error.value = 'No se pudo consultar la referencia. Comprueba la conexión.'
    }
}, { immediate:true })
</script>

<template>
    <div ref="panel" class="grid gap-4">
        <TButton v-if="toggleLabel" variant="secondary" class="justify-self-start" :aria-controls="id"
            :aria-expanded="expanded" @click="expanded=!expanded">
            <template #icon><BookOpen/></template>
            {{ expanded ? 'Ocultar referencia ISO' : toggleLabel }}
        </TButton>
        <div :id v-show="expanded" class="grid gap-5">
            <div v-if="error" class="flex flex-wrap items-center gap-3">
                <p role="alert" class="text-danger">{{ error }}</p>
                <TButton variant="secondary" @click="retry++">Reintentar</TButton>
            </div>
            <p v-else-if="!reference" role="status" class="text-muted">Consultando la referencia ISO…</p>
            <template v-else>
                <section class="grid gap-3">
                    <div class="grid gap-1 rounded-lg bg-soft p-4">
                        <p class="font-semibold">{{ reference.edition }}</p>
                        <p>{{ reference.framework==='requirement' ? 'Requisito del SGSI · Capítulo' : 'Anexo A · Familia' }} {{ reference.section }}</p>
                        <p class="text-sm text-muted">{{ pages(reference.page, reference.end_page) }}</p>
                    </div>
                    <h3>{{ reference.framework==='requirement' ? 'Texto del requisito' : 'Texto del control' }}</h3>
                    <IsoText :text="reference.statement"/>
                </section>
                <section v-if="reference.framework==='annex' && reference.guide_page" class="grid gap-4 border-t border-line pt-5">
                    <div class="grid gap-1 rounded-lg bg-soft p-4">
                        <h3>Guía NCh-ISO/IEC 27002:2022</h3>
                        <p>{{ reference.code.replace(/^A\./, '') }} · {{ reference.guide_title }}</p>
                        <p class="text-sm text-muted">{{ pages(reference.guide_page, reference.guide_end_page) }}</p>
                    </div>
                    <div v-if="reference.purpose" class="grid gap-2">
                        <h3>Propósito</h3><IsoText :text="reference.purpose"/>
                    </div>
                    <div v-if="reference.guidance" class="grid gap-2">
                        <h3>Orientación</h3><IsoText :text="reference.guidance"/>
                    </div>
                    <div v-if="reference.additional" class="grid gap-2">
                        <h3>Otra información</h3><IsoText :text="reference.additional"/>
                    </div>
                </section>
                <TButton v-if="toggleLabel" variant="secondary" class="justify-self-start"
                    @click="backToDecision">Volver a la evaluación</TButton>
            </template>
        </div>
    </div>
</template>
