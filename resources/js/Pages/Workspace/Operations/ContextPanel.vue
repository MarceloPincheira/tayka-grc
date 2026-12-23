<script setup lang="ts">
import { computed, nextTick, onMounted, provide, ref, watch } from 'vue'
import Correction from './Correction.vue'
import Impact from './Impact.vue'
import Lessons from './Lessons.vue'
import Reviews from './Reviews.vue'
import RecordForm from './RecordForm.vue'
import { refreshOperations } from './context'
import type { Operations, Option, Reviews as ReviewData } from './types'

const props = defineProps<{
    kind: string
    id: number
    source?: string
    label: string
    anchor?: string
    auto?: boolean
}>()
const emit = defineEmits<{ draft: [text: string] }>()
type Context = Partial<Operations> & { origin?: string; manage?: boolean; actions?: (Option & { company: number })[]; prior?: Option[] }
const data = ref<Context>()
const error = ref('')
const busy = ref(false)
const panel = ref<HTMLDetailsElement>()

async function load() {
    if (busy.value) return
    busy.value = true
    error.value = ''
    try {
        const query = props.source ? '?source=' + encodeURIComponent(props.source) : ''
        const response = await fetch('/operaciones/contexto/' + props.kind + '/' + props.id + query, {
            headers: { Accept: 'application/json' }, cache: 'no-store',
        })
        if (!response.ok || response.redirected) throw new Error()
        data.value = await response.json()
    } catch {
        error.value = 'La información no está disponible para este registro.'
    } finally {
        busy.value = false
    }
}
provide(refreshOperations, load)
function toggle() {
    if (panel.value?.open && !data.value && !error.value) void load()
}
watch(() => props.auto, async open => {
    if (open) await reveal()
})
async function reveal() {
    if (!panel.value) return
    panel.value.open = true
    await nextTick()
    panel.value.scrollIntoView({ block: 'nearest' })
    if (!data.value) await load()
}
onMounted(() => { if (props.auto) void reveal() })

const reviewProps = computed(() => ({
    services: [], exceptions: [], overdue: [], decisions: [], recipients: [], campaigns: [],
    officer: false, companies: [], proofs: {}, actions: [],
    ...data.value,
}) as ReviewData & { officer: boolean; companies: Option[]; proofs: Record<number, Option[]>; actions: { id: number; name: string; company: number }[] })
const reviewPart = computed(() => {
    if (props.kind === 'servicio') return 'services'
    if (props.kind === 'riesgos' || props.kind === 'control') return 'exceptions'
    if (props.kind === 'campanas') return 'campaigns'
    return undefined
})
const lessonSource: Record<string, string> = { acciones: 'actions', incidentes: 'incidents', auditorias: 'audits' }
</script>

<template>
    <details :id="anchor" ref="panel" class="min-w-0 scroll-mt-24 rounded-lg border border-line p-3" @toggle="toggle">
        <summary class="cursor-pointer font-semibold text-brand">{{ label }}</summary>
        <p v-if="error" role="alert" class="mt-3 text-danger">{{ error }}</p>
        <button v-if="error" type="button" class="text-brand underline" @click="load">Volver a consultar</button>
        <p v-if="busy && !data" role="status" class="mt-3 text-muted">Cargando…</p>
        <div v-if="data" class="mt-3 grid min-w-0 gap-4">
            <Impact v-if="data.nodes && data.edges && data.origin" :origin="data.origin" :nodes="data.nodes"
                :edges="data.edges" :companies="data.companies ?? []" />
            <Correction v-for="failure in data.failures" :key="failure.id" :item="failure" :at-action="kind === 'acciones'"
                :positions="data.positions ?? []" :proofs="data.proofs?.[failure.company_id] ?? []" :actions="data.actions ?? []" />
            <Reviews v-if="reviewPart" :part="reviewPart" v-bind="reviewProps" />
            <Reviews v-if="data.overdue?.length" part="overdue" v-bind="reviewProps" />
            <Lessons v-if="lessonSource[kind] && data.lessons" :source="lessonSource[kind]" :id :lessons="data.lessons"
                :actions="data.actions ?? []" :prior="data.prior ?? []" :manage="!!data.manage" />
            <template v-if="kind === 'pregunta'">
                <p v-if="!data.suggestions?.length" class="text-muted">Sin sugerencias del asistente con fuentes vigentes.</p>
                <article v-for="suggestion in data.suggestions" :key="suggestion.id" class="grid gap-3">
                    <p v-for="source in suggestion.sources" :key="source.type + source.id" class="text-sm text-muted">
                        {{ source.type === 'answer' ? 'Respuesta' : 'Evidencia' }} #{{ source.id }} · {{ source.version }}
                    </p>
                    <RecordForm :path="'propuesta/' + suggestion.id" label="Actualizar borrador">
                        <label class="sm:col-span-2">Propuesta
                            <textarea class="ds-input" :value="suggestion.text" name="text" required />
                        </label>
                    </RecordForm>
                    <button type="button" class="w-fit font-semibold text-brand underline" @click="emit('draft', suggestion.text)">Usar como borrador</button>
                    <RecordForm :path="'propuesta/' + suggestion.id" label="Descartar">
                        <input type="hidden" name="text" value="" />
                    </RecordForm>
                </article>
            </template>
        </div>
    </details>
</template>
