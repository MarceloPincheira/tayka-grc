<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { FilePlus2, Plus, UserPlus } from 'lucide-vue-next'
import RecordSummary from '../../../Design/RecordSummary.vue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import { assessmentTitle, controlActions } from './assessment'
import AssessmentFiles from '../Maturity/AssessmentFiles.vue'
import AssessmentLevels from '../Maturity/AssessmentLevels.vue'
import ControlEditor from './ControlEditor.vue'
import IsoReference from '../Catalog/IsoReference.vue'
import { framework, type Cell, type Controls } from '../types'
import { controlOwner, linkedDocuments } from './coverageView'
import { versionDate } from '../Documents/libraryContent'
import DocumentLink from '../Documents/DocumentLink.vue'
import RequestForm from '../Evidence/RequestForm.vue'
import RequestDetail from '../Evidence/RequestDetail.vue'
import { requestBatches, reviewPosition } from '../Evidence/requestBatches'
import ControlRequests from './ControlRequests.vue'
import ControlMeasureList from '../Measures/ControlMeasureList.vue'
import MeasureTaskDialog from '../Measures/MeasureTaskDialog.vue'
import type { MeasureTask } from '../Measures/controlMeasures'
import WorkDialog from '../Shared/WorkDialog.vue'
import ContextPanel from '../../Workspace/Operations/ContextPanel.vue'

const props = defineProps<{ cell: Cell, data: Controls }>()
defineEmits<{ close: [] }>()
const id = useId()
const latest = computed(() => props.cell.history[0])
const evaluationTitle = computed(() => assessmentTitle(latest.value))
const actions = computed(() => controlActions(props.cell, props.data))
const tabs = ['Resumen', 'Implementación', 'Evidencias', 'Documentos', 'Riesgos', 'Historial']
const active = ref(0)
const operationPage = usePage<{ auth: { roles: string[] } }>()
const operationQuery = computed(() => new URL(operationPage.url, window.location.origin).searchParams)
const work = computed(() => props.data.evidenceWork)
const creating = ref(false)
const requestId = ref(0)
const decision = computed(() => work.value.decisions.find(d => d.id === props.cell.id))
const requests = computed(() => requestBatches(work.value.items.filter(item => item.decision_id === props.cell.id),
    '', '', {}, props.data.today).flatMap(batch => batch.visible))
const pending = computed(() => requests.value.filter(item => item.status !== 'approved'))
const approved = computed(() => requests.value.filter(item => item.status === 'approved'))
const deliveries = computed(() => pending.value.filter(item => item.can_submit &&
    (item.status === 'open' || item.status === 'observed')))
const evidenceDestination = computed(() => {
    if (deliveries.value.length === 1) return '/evidencias?request_id=' + deliveries.value[0].id
    if (!deliveries.value.length && decision.value && actions.value.request) {
        return '/evidencias?decision_id=' + decision.value.id
    }
})
const review = computed(() => reviewPosition(requests.value, requestId.value))
const summary = computed(() => props.cell.evidence_summary)
const documents = computed(() => linkedDocuments(props.cell.history))
const policyTitles = computed(() => new Map(props.data.policies.map(policy => [policy.id, policy.title + ' · v' + policy.number])))
const measureTask = ref<MeasureTask>()
const requestPrimary = computed(() => actions.value.primary === 'request' && !!decision.value)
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
    active.value = (index + tabs.length) % tabs.length
    saved.value = ''
    document.getElementById(id + '-tab-' + active.value)?.focus()
}

async function finishMeasure(message = '') {
    const task = measureTask.value
    if (!task) return
    const key = 'measure' in task ? task.mode + '-' + task.measure.id : task.mode
    measureTask.value = undefined
    saved.value = message
    await nextTick()
    const trigger = document.querySelector<HTMLButtonElement>(`dialog[open] [data-measure-task="${key}"]`)
    if (message) result.value?.focus()
    else (trigger ?? document.getElementById(id + '-tab-1'))?.focus()
}

async function returnToControl(created = false) {
    const previous = requestId.value
    creating.value = false
    requestId.value = 0
    saved.value = created ? 'Solicitud creada.' : ''
    if (created) active.value = 2
    await nextTick()
    const row = document.querySelector<HTMLButtonElement>(`dialog[open] [data-request="${previous}"]`)
    if (created) result.value?.focus()
    else (row ?? document.getElementById(id + '-tab-' + active.value))?.focus()
}

function confirmDiscard() {
    return !dirty.value || window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos?')
}
const stopGuard = router.on('before', ({ detail: { visit } }) => {
    if (visit.method === 'get' && !visit.prefetch) return confirmDiscard()
})
onBeforeUnmount(stopGuard)

async function finish(success: boolean, evidence = false) {
    if (!success && !confirmDiscard()) return
    saved.value = ''
    if (success) {
        active.value = editor.value === 'reuse' ? 2 : editor.value === 'assess' ? 1 : 0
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
    else if (evidence) select(2)
    else document.getElementById(trigger)?.focus()
}
</script>

<template>
    <RequestForm v-if="creating && decision" :initial="cell.id" require-initial :decisions="work.decisions"
        :positions="work.positions" :staffed="work.staffed" @close="returnToControl()" @saved="returnToControl(true)"/>
    <RequestDetail v-else-if="review" v-bind="review" embedded :total="requests.length" :today="data.today"
        :positions="work.positions" :staffed="work.staffed" @move="requestId=$event" @close="returnToControl()"/>
    <MeasureTaskDialog v-else-if="measureTask" :task="measureTask" :data :cell
        @close="finishMeasure()" @saved="finishMeasure($event)"/>
    <WorkDialog v-else panel :title="cell.code+' · '+cell.name" :dirty @close="$emit('close')">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 pb-3 sm:px-7">
                <div class="min-w-0 flex-auto">
                    <p class="font-semibold">{{ cell.company }} · {{ cell.service }}</p>
                    <p class="text-muted">{{ framework[cell.framework] }} · {{ cell.edition }}</p>
                    <p v-if="data.filters.date && data.filters.date !== data.today" class="ds-label">Consulta al {{ versionDate(data.filters.date) }}</p>
                </div>
                <template v-if="!editor">
                    <TButton v-if="actions.primary === 'assign'" :id="id+'-assign'" @click="editor='assign'">
                        <template #icon><UserPlus/></template>Asignar cargo
                    </TButton>
                    <TButton v-else-if="requestPrimary" aria-haspopup="dialog" @click="creating=true">
                        <template #icon><FilePlus2/></template>Solicitar evidencia
                    </TButton>
                    <TButton v-else-if="actions.primary === 'assess'" :id="id+'-assess'" @click="editor='assess'">
                        <template #icon><Plus/></template>{{ evaluationTitle }}
                    </TButton>
                </template>
            </div>
        </template>
        <ControlEditor v-if="editor" :mode="editor" :cell :data :reusable
            @dirty="dirty=true" @cancel="finish(false)" @evidence="finish(false, true)" @saved="finish(true)"/>
        <template v-else>
            <RecordSummary :facts="[
                { label: 'Cargo responsable', value: controlOwner(cell) },
                { label: 'Próxima revisión', value: versionDate(cell.review_on) },
                { label: 'Período', value: versionDate(cell.period_from) + ' al ' + versionDate(cell.period_until) },
            ]">
                <template #status>
                    <div class="flex flex-wrap gap-2">
                        <TStatus tone="neutral">{{ cell.applicable ? 'Aplica' : 'No aplica' }}</TStatus>
                        <template v-if="cell.applicable">
                            <TStatus :tone="cell.implemented ? 'info' : 'neutral'">{{ cell.implemented ? 'Implementado' : 'En proceso' }}</TStatus>
                            <TStatus :tone="cell.verified ? 'success' : 'warning'">{{ cell.verified ? 'Respaldo verificado' : 'Verificación pendiente' }}</TStatus>
                        </template>
                    </div>
                </template>
            </RecordSummary>
            <p v-if="cell.period_until < data.today" class="mt-3 text-muted">El alcance terminó. Las evaluaciones y sus vínculos quedan disponibles para consulta.</p>
            <div role="tablist" aria-label="Detalle de control" class="mt-3 flex flex-wrap gap-x-3 border-b border-line sm:gap-x-5"
                @keydown.left.prevent="select(active-1)" @keydown.right.prevent="select(active+1)"
                @keydown.home.prevent="select(0)" @keydown.end.prevent="select(tabs.length-1)">
                <button v-for="(tab,index) in tabs" :id="id+'-tab-'+index" :key="tab" role="tab"
                    :aria-controls="id+'-panel'" :aria-selected="active===index" :tabindex="active===index ? 0 : -1"
                    class="min-h-11 border-b-2 border-transparent text-[13px] font-semibold text-muted hover:text-ink aria-selected:border-brand aria-selected:text-brand sm:text-sm"
                    @click="select(index)">
                    {{ tab }}
                </button>
            </div>
            <div :id="id+'-panel'" role="tabpanel" :aria-labelledby="id+'-tab-'+active" tabindex="0"
                class="mt-4 grid gap-4">
                <p v-if="saved" ref="result" role="status" tabindex="-1" class="rounded-lg bg-success-soft p-3 text-success">{{ saved }}</p>
                <template v-if="active === 0">
                    <ContextPanel kind="impacto" source="decision" :id="cell.id" label="Mapa de impacto"
                        :auto="operationQuery.get('panel') === 'impacto'" />
                    <ContextPanel v-if="operationPage.props.auth.roles.includes('oficial')" kind="control" :id="cell.id" label="Excepciones compensadas por este control" />
                    <div v-if="cell.applicable" class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3>Respaldo del control</h3>
                            <p v-if="summary.required" class="mt-1 text-sm text-muted">
                                {{ summary.approved }} de {{ summary.required }} {{ summary.required === 1 ? 'solicitud' : 'solicitudes' }} con respaldo aprobado y vigente.
                            </p>
                            <p v-else-if="cell.documents.length" class="mt-1 text-sm text-muted">Hay evidencia vinculada sin solicitudes directas visibles.</p>
                            <p v-else class="mt-1 text-sm text-muted">Sin solicitudes visibles para la fecha consultada.</p>
                            <p v-if="cell.implemented && !cell.verified" class="mt-1 text-sm text-muted">
                                Falta acreditar la implementación durante todo el período evaluado.
                            </p>
                        </div>
                        <TButton size="sm" variant="secondary" @click="select(2)">Ver evidencias</TButton>
                    </div>
                    <ControlRequests v-if="pending.length" title="Solicitudes abiertas" :items="pending" @open="requestId=$event">
                        <TButton v-if="decision && actions.request" variant="ghost" class="justify-self-start" aria-haspopup="dialog" @click="creating=true">
                            <template #icon><FilePlus2/></template>Solicitar otra evidencia
                        </TButton>
                    </ControlRequests>
                    <details v-if="cell.applicable" class="border-t border-line pt-3">
                        <summary>Justificación de aplicabilidad</summary>
                        <p class="whitespace-pre-line">{{ cell.justification }}</p>
                    </details>
                    <div v-else>
                        <h3>Motivo de la exclusión</h3>
                        <p class="whitespace-pre-line">{{ cell.justification }}</p>
                    </div>
                    <section v-if="cell.iso || cell.guidance" class="grid gap-3 border-t border-line pt-3">
                        <IsoReference v-if="cell.iso" :edition-id="cell.edition_id" :as-of="data.filters.date"
                            :toggle-label="cell.framework==='annex'?'Consultar control y guía ISO 27002':'Consultar requisito ISO 27001'"/>
                        <details v-else>
                            <summary>Orientación ISO 27002</summary>
                            <p class="whitespace-pre-line">{{ cell.guidance }}</p>
                        </details>
                    </section>
                </template>
                <template v-else-if="active === 1">
                    <template v-if="cell.applicable">
                        <section aria-label="Madurez del control" class="grid gap-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3>Madurez del control</h3>
                                <span v-if="latest" class="text-muted">Evaluación del {{ versionDate(latest.created_at) }}</span>
                            </div>
                            <p class="text-sm text-muted">El nivel actual y el objetivo de este alcance alimentan la matriz de Madurez.</p>
                            <p v-if="latest?.current_level == null" class="text-muted">Sin evaluar · Fuera del promedio de madurez</p>
                            <AssessmentLevels v-if="latest" :assessment="latest"/>
                        </section>
                        <AssessmentFiles v-if="latest" :assessment="latest" :evidence="cell.documents" :policies="data.policies"/>
                        <TButton v-if="actions.assess && actions.primary !== 'assess'" :id="id+'-assess'" variant="secondary"
                            class="justify-self-start" @click="editor='assess'">
                            <template #icon><Plus/></template>{{ evaluationTitle }}
                        </TButton>
                        <ControlMeasureList :data :cell @task="measureTask=$event" @request="select(2)"/>
                        <details v-if="latest?.measure" class="border-t border-line pt-3">
                            <summary class="cursor-pointer font-semibold text-brand">Medidas en la última evaluación</summary>
                            <p class="mt-2 whitespace-pre-line wrap-anywhere">{{ latest.measure }}</p>
                        </details>
                    </template>
                    <p v-else class="text-muted">El control está excluido de este alcance.</p>
                </template>
                <template v-else-if="active === 2">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3>Solicitudes de evidencia</h3>
                        <div class="flex flex-wrap gap-2">
                            <Link v-if="evidenceDestination" :href="evidenceDestination"
                                class="ds-action inline-flex min-h-10 items-center gap-2 rounded-lg border border-line px-4 py-2 text-sm font-semibold text-brand hover:bg-soft">
                                <FilePlus2 :size="16" aria-hidden="true"/>Agregar evidencia
                            </Link>
                            <TButton v-if="decision && actions.request && !requestPrimary" variant="secondary" aria-haspopup="dialog" @click="creating=true">
                                <template #icon><FilePlus2/></template>{{ pending.length ? 'Solicitar otra evidencia' : 'Solicitar evidencia' }}
                            </TButton>
                        </div>
                    </div>
                    <p v-if="deliveries.length > 1" class="text-sm text-muted">Elige la solicitud que corresponde al archivo que quieres adjuntar.</p>
                    <p v-else-if="evidenceDestination && !deliveries.length" class="text-sm text-muted">
                        Para adjuntar un archivo, crea primero la solicitud de este alcance. La evidencia queda disponible para evaluar después de su aprobación.
                    </p>
                    <p v-else-if="decision && actions.request" class="text-sm text-muted">
                        Al solicitar evidencia puedes programar entregas periódicas.
                    </p>
                    <p v-if="data.filters.date && data.filters.date !== data.today" class="text-sm text-muted">
                        Las solicitudes muestran su estado actual. Los respaldos corresponden a la fecha consultada.
                    </p>
                    <ControlRequests v-if="pending.length" title="Solicitudes abiertas" :items="pending" @open="requestId=$event"/>
                    <ControlRequests v-if="approved.length" title="Solicitudes aprobadas" :items="approved" @open="requestId=$event"/>
                    <p v-if="!requests.length" class="text-muted">Sin solicitudes visibles para este alcance.</p>
                    <h3 class="border-t border-line pt-3">Respaldos vigentes</h3>
                    <div v-for="file in cell.documents" :key="file.id" class="grid gap-1 border-b border-line pb-3">
                        <a :href="'/evidencias/versiones/'+file.id">{{ file.title }} · v{{ file.number }}</a>
                        <p class="text-muted">Período cubierto del {{ versionDate(file.period_from) }} al {{ versionDate(file.period_until) }}</p>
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
                <template v-else-if="active === 3">
                    <h3>Documentos vinculados a evaluaciones</h3>
                    <p v-if="!documents.length" class="text-muted">Sin documentos visibles vinculados a este control.</p>
                    <div v-for="doc in documents" :key="doc.document_version_id" class="grid gap-1 border-b border-line pb-3">
                        <DocumentLink :id="doc.document_version_id" :previewable="doc.document_previewable">
                            {{ policyTitles.get(doc.document_version_id) || 'Versión documental #'+doc.document_version_id }}
                        </DocumentLink>
                        <p class="text-xs text-muted">Última evaluación vinculada · {{ versionDate(doc.created_at) }}</p>
                    </div>
                </template>
                <template v-else-if="active === 4">
                    <h3>Riesgos asociados</h3>
                    <p v-if="!cell.risks.length" class="text-muted">Sin riesgos visibles asociados a este control en la empresa.</p>
                    <Link v-for="risk in cell.risks" :key="risk.id" :href="'/riesgos?id='+risk.id">{{ risk.name }}</Link>
                    <div v-if="data.can_risk || data.can_committee" class="flex flex-wrap gap-4">
                        <Link v-if="data.can_risk" :href="'/riesgos?control='+cell.control_id">Ver impacto en riesgos</Link>
                        <Link v-if="data.can_committee" :href="'/comite?origin_type=control&origin_id='+cell.control_id">Elevar al comité</Link>
                    </div>
                    <section v-if="cell.topics.length" class="grid gap-3">
                        <h3>Decisiones del comité</h3>
                        <article v-for="topic in cell.topics" :key="topic.id" class="grid gap-2 border-t border-line pt-3">
                            <p>{{ topic.title }} · {{ versionDate(topic.resolved_at) }} · {{ topic.status }}</p>
                            <Link v-if="data.can_committee" :href="'/comite#asunto-'+topic.id">Ver acuerdo</Link>
                            <Link v-for="task in topic.actions" :key="task.id" :href="'/acciones?id='+task.id">
                                {{ task.name }} · {{ task.progress }} % · Plazo {{ versionDate(task.due_on) }}
                            </Link>
                        </article>
                    </section>
                </template>
                <template v-else>
                    <h3>Evaluaciones registradas</h3>
                    <p v-if="!cell.history.length" class="text-muted">Sin evaluaciones anteriores.</p>
                    <section v-for="a in cell.history" :key="a.id" class="grid gap-3 border-t border-line pt-3">
                        <p class="ds-label">{{ versionDate(a.created_at) }} · Edición {{ a.edition }} · {{ controlOwner(a) }}</p>
                        <p class="font-semibold">{{ a.implemented ? 'Implementado' : 'En proceso' }}</p>
                        <p v-if="a.measure" class="whitespace-pre-line wrap-anywhere">{{ a.measure }}</p>
                        <p v-else class="text-sm text-muted">Sin medidas vinculadas al evaluar.</p>
                        <AssessmentLevels :assessment="a"/>
                        <AssessmentFiles :assessment="a" :evidence="cell.documents" :policies="data.policies"/>
                    </section>
                </template>
            </div>
        </template>
    </WorkDialog>
</template>
