<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { FilePlus2, Plus, UserPlus } from 'lucide-vue-next'
import RecordSummary from '../../../Design/RecordSummary.vue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import { controlActions } from './assessment'
import AssessmentFiles from '../Maturity/AssessmentFiles.vue'
import AssessmentLevels from '../Maturity/AssessmentLevels.vue'
import ControlEditor from './ControlEditor.vue'
import IsoReference from '../Catalog/IsoReference.vue'
import { framework, stateNames, type Cell, type Controls } from '../types'
import WorkDialog from '../Shared/WorkDialog.vue'

const props = defineProps<{ cell: Cell, data: Controls }>()
defineEmits<{ close: [] }>()
const id = useId()
const latest = computed(() => props.cell.history[0])
const actions = computed(() => controlActions(props.cell, props.data))
const requestUrl = computed(() => '/evidencias?decision_id=' + props.cell.id)
const tabs = computed(() => [
    { label: 'Resumen' },
    { label: 'Evidencias', count: props.cell.documents.length },
    { label: 'Historial', count: props.cell.history.length },
    { label: 'Vínculos' },
])
const active = ref(0)
const editor = ref<'assign' | 'assess' | 'reuse'>()
const dirty = ref(false)
const saved = ref('')
const result = ref<HTMLElement>()
const reusable = computed(() => {
    const { cell, data } = props
    const controls = new Set([cell.control_id])
    for (const link of data.links) {
        if (link.control_id === cell.control_id) controls.add(link.equivalent_id)
        if (link.equivalent_id === cell.control_id) controls.add(link.control_id)
    }
    const until = cell.period_from > data.today ? cell.period_from : data.today
    return data.evidence.filter(v => controls.has(v.control_id) && v.company_id === cell.company_id && v.service === cell.service
        && v.period_from <= cell.period_from && v.period_until >= until && v.valid_until >= until
        && !cell.documents.some(file => file.id === v.id))
})

function select(index: number) {
    active.value = (index + tabs.value.length) % tabs.value.length
    saved.value = ''
    document.getElementById(id + '-tab-' + active.value)?.focus()
}

function confirmDiscard() {
    return !dirty.value || window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos?')
}
const stopGuard = router.on('before', ({ detail: { visit } }) => {
    if (visit.method === 'get' && !visit.prefetch) return confirmDiscard()
})
onBeforeUnmount(stopGuard)

async function finish(success: boolean) {
    if (!success && !confirmDiscard()) return
    saved.value = ''
    if (success) {
        active.value = editor.value === 'reuse' ? 1 : 0
        const { today, filters } = props.data
        saved.value = editor.value === 'assign' ? 'Cargo asignado.' : editor.value === 'reuse' ? 'Evidencia vinculada.'
            : 'Evaluación guardada el ' + today + '.' + (filters.date && filters.date < today
                ? ' Consulta la fecha de hoy para verla en el historial.' : '')
    }
    const trigger = id + '-' + editor.value
    editor.value = undefined
    dirty.value = false
    await nextTick()
    if (success) result.value?.focus()
    else document.getElementById(trigger)?.focus()
}
</script>

<template>
    <WorkDialog panel :title="cell.code+' · '+cell.name" :dirty @close="$emit('close')">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 pb-3 sm:px-7">
                <div class="min-w-0 flex-auto">
                    <p class="font-semibold">{{ cell.company }} · {{ cell.service }}</p>
                    <p class="text-muted">{{ framework[cell.framework] }} · {{ cell.edition }}</p>
                    <p v-if="data.filters.date && data.filters.date !== data.today" class="ds-label">Consulta al {{ data.filters.date }}</p>
                </div>
                <template v-if="!editor">
                    <TButton v-if="actions.primary === 'assign'" :id="id+'-assign'" @click="editor='assign'">
                        <template #icon><UserPlus/></template>Asignar cargo
                    </TButton>
                    <Link v-else-if="actions.primary === 'request'" :href="requestUrl"
                        class="min-h-10 rounded-lg bg-brand px-4 py-2 text-on-brand hover:bg-brand-hover">
                        <FilePlus2 aria-hidden="true" class="size-4"/>Solicitar evidencia
                    </Link>
                    <TButton v-else-if="actions.primary === 'assess'" :id="id+'-assess'" @click="editor='assess'">
                        <template #icon><Plus/></template>Nueva evaluación
                    </TButton>
                </template>
            </div>
        </template>
        <ControlEditor v-if="editor" :mode="editor" :cell :data :reusable
            @dirty="dirty=true" @cancel="finish(false)" @saved="finish(true)"/>
        <template v-else>
            <RecordSummary :facts="[
                { label: 'Cargo responsable', value: cell.owner || 'Sin asignar' },
                { label: 'Próxima revisión', value: cell.review_on || 'Sin fecha' },
                { label: 'Período', value: cell.period_from + ' al ' + cell.period_until },
            ]">
                <template #status>
                    <div class="flex flex-wrap gap-2">
                        <TStatus :tone="cell.applicable ? 'success' : 'neutral'">{{ cell.applicable ? 'Aplica' : 'No aplica' }}</TStatus>
                        <template v-if="cell.applicable">
                            <TStatus :tone="cell.implemented ? 'success' : 'warning'">{{ cell.implemented ? 'Implementado' : 'En proceso' }}</TStatus>
                            <TStatus :tone="cell.verified ? 'success' : 'warning'">{{ cell.verified ? 'Respaldo verificado' : 'Verificación pendiente' }}</TStatus>
                        </template>
                    </div>
                </template>
            </RecordSummary>
            <p v-if="cell.period_until < data.today" class="mt-3 text-muted">El alcance terminó. Las evaluaciones y sus vínculos quedan disponibles para consulta.</p>
            <div role="tablist" aria-label="Detalle de control" class="mt-3 flex flex-wrap gap-x-3 border-b border-line sm:gap-x-5"
                @keydown.left.prevent="select(active-1)" @keydown.right.prevent="select(active+1)"
                @keydown.home.prevent="select(0)" @keydown.end.prevent="select(tabs.length-1)">
                <button v-for="(tab,index) in tabs" :id="id+'-tab-'+index" :key="tab.label" role="tab"
                    :aria-controls="id+'-panel'" :aria-selected="active===index" :tabindex="active===index ? 0 : -1"
                    class="min-h-11 border-b-2 border-transparent text-[13px] font-semibold text-muted hover:text-ink aria-selected:border-brand aria-selected:text-brand sm:text-sm"
                    @click="select(index)">
                    {{ tab.label }}<span v-if="tab.count" class="hidden sm:inline"> ({{ tab.count }})</span>
                </button>
            </div>
            <div :id="id+'-panel'" role="tabpanel" :aria-labelledby="id+'-tab-'+active" tabindex="0"
                class="mt-4 grid gap-4">
                <p v-if="saved" ref="result" role="status" tabindex="-1" class="rounded-lg bg-success-soft p-3 text-success">{{ saved }}</p>
                <template v-if="active === 0">
                    <template v-if="cell.applicable">
                        <section aria-label="Madurez del control" class="grid gap-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3>Madurez del control</h3>
                                <span v-if="latest" class="text-muted">Evaluación del {{ latest.created_at.slice(0,10) }}</span>
                            </div>
                            <p v-if="latest?.current_level == null" class="text-muted">Sin evaluar · Fuera del promedio de madurez</p>
                            <AssessmentLevels v-if="latest" :assessment="latest"/>
                        </section>
                        <div class="grid gap-1 border-t border-line pt-3">
                            <p class="ds-label">Medida implementada</p>
                            <p class="whitespace-pre-line font-semibold">{{ cell.measure || 'Sin evaluación registrada' }}</p>
                        </div>
                        <AssessmentFiles v-if="latest" :assessment="latest" :evidence="cell.documents" :policies="data.policies"/>
                        <TButton v-if="actions.assess && actions.primary !== 'assess'" :id="id+'-assess'" variant="secondary"
                            class="justify-self-start" @click="editor='assess'">
                            <template #icon><Plus/></template>Nueva evaluación
                        </TButton>
                    </template>
                    <div v-else>
                        <h3>Motivo de la exclusión</h3>
                        <p class="whitespace-pre-line">{{ cell.justification }}</p>
                    </div>
                </template>
                <section v-if="active <= 1 && cell.open_requests.length" aria-label="Solicitudes abiertas" class="grid gap-3">
                    <h3>Solicitudes abiertas</h3>
                    <ul class="grid gap-2">
                        <li v-for="request in cell.open_requests" :key="request.id"
                            class="flex flex-wrap items-center gap-2 rounded-lg bg-soft px-3 py-2">
                            <Link :href="'/evidencias?request_id='+request.id" class="min-w-0 flex-auto wrap-anywhere">
                                #{{ request.id }} · {{ request.title }}
                            </Link>
                            <span class="text-muted tabular-nums">Plazo {{ request.due_on }}</span>
                            <TStatus :tone="request.status === 'review' ? 'info' : 'warning'">{{ stateNames[request.status] }}</TStatus>
                        </li>
                    </ul>
                    <Link v-if="actions.request" :href="requestUrl" class="justify-self-start">
                        <FilePlus2 aria-hidden="true" class="size-4"/>Solicitar otra evidencia
                    </Link>
                </section>
                <template v-if="active === 1">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3>Respaldo del control</h3>
                        <Link v-if="actions.request && !cell.open_requests.length && actions.primary !== 'request'"
                            :href="requestUrl">Solicitar evidencia</Link>
                    </div>
                    <div v-for="file in cell.documents" :key="file.id" class="grid gap-1 border-b border-line pb-3">
                        <a :href="'/evidencias/versiones/'+file.id">{{ file.title }} · v{{ file.number }}</a>
                        <p class="text-muted">Período cubierto del {{ file.period_from }} al {{ file.period_until }}</p>
                        <span v-if="!file.available_today" class="text-warning">No disponible para evaluar hoy</span>
                    </div>
                    <p v-if="!cell.documents.length" class="text-muted">Sin evidencias vigentes visibles para este alcance y fecha.</p>
                    <AssessmentFiles v-if="latest" :assessment="latest" :evidence="cell.documents" :policies="data.policies" skip-listed/>
                    <template v-if="actions.reuse">
                        <TButton v-if="reusable.length" :id="id+'-reuse'" class="justify-self-start" variant="secondary"
                            @click="editor='reuse'">Reutilizar respaldo de un control equivalente</TButton>
                        <p v-else class="text-muted">No hay otro respaldo vigente de un control vinculado que cubra esta empresa, servicio y período.</p>
                    </template>
                </template>
                <template v-else-if="active === 2">
                    <h3>Evaluaciones registradas</h3>
                    <p v-if="!cell.history.length" class="text-muted">Sin evaluaciones anteriores.</p>
                    <section v-for="a in cell.history" :key="a.id" class="grid gap-3 border-t border-line pt-3">
                        <p class="ds-label">{{ a.created_at.slice(0,10) }} · Edición {{ a.edition }} · {{ a.owner || 'Sin asignar' }}</p>
                        <p class="font-semibold">{{ a.implemented ? 'Implementado' : 'En proceso' }} · {{ a.measure }}</p>
                        <AssessmentLevels :assessment="a"/>
                        <AssessmentFiles :assessment="a" :evidence="cell.documents" :policies="data.policies"/>
                    </section>
                </template>
                <template v-else-if="active === 3">
                    <div>
                        <h3>Aplicabilidad</h3>
                        <p class="whitespace-pre-line">{{ cell.justification }}</p>
                    </div>
                    <section v-if="cell.iso || cell.guidance" class="grid gap-3 border-t border-line pt-3">
                        <p v-if="cell.measure"><strong>Medida implementada</strong> · {{ cell.measure }}</p>
                        <AssessmentFiles v-if="latest" :assessment="latest" :evidence="cell.documents" :policies="data.policies"/>
                        <IsoReference v-if="cell.iso" :edition-id="cell.edition_id" :as-of="data.filters.date"
                            :toggle-label="cell.framework==='annex'?'Consultar control y guía ISO 27002':'Consultar requisito ISO 27001'"/>
                        <details v-else>
                            <summary>Orientación ISO 27002</summary>
                            <p class="whitespace-pre-line">{{ cell.guidance }}</p>
                        </details>
                    </section>
                    <div v-if="data.can_risk || data.can_committee" class="flex flex-wrap gap-4">
                        <Link v-if="data.can_risk" :href="'/riesgos?control='+cell.control_id">Ver impacto en riesgos</Link>
                        <Link v-if="data.can_committee" :href="'/comite?origin_type=control&origin_id='+cell.control_id">Elevar al comité</Link>
                    </div>
                    <section v-if="cell.topics.length" class="grid gap-3">
                        <h3>Decisiones del comité</h3>
                        <article v-for="topic in cell.topics" :key="topic.id" class="grid gap-2 border-t border-line pt-3">
                            <p>{{ topic.title }} · {{ topic.resolved_at.slice(0,10) }} · {{ topic.status }}</p>
                            <Link v-if="data.can_committee" :href="'/comite#asunto-'+topic.id">Ver acuerdo</Link>
                            <Link v-for="task in topic.actions" :key="task.id" :href="'/acciones?id='+task.id">
                                {{ task.name }} · {{ task.progress }} % · Plazo {{ task.due_on }}
                            </Link>
                        </article>
                    </section>
                </template>
            </div>
        </template>
    </WorkDialog>
</template>
