<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ArrowLeft, ArrowRight, CalendarRange, Plus, Search } from 'lucide-vue-next'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import TButton from '../../Design/TButton.vue'
import PositionField from '../../Design/PositionField.vue'
import TField from '../../Design/TField.vue'
import TProgress from '../../Design/TProgress.vue'
import TGuidedRiskMatrix from '../../Design/TGuidedRiskMatrix.vue'
import { formatRisk } from '../../Design/guidedRisk'
import TRiskMatrix from '../../Design/TRiskMatrix.vue'
import TStatus from '../../Design/TStatus.vue'
import EntrySummary from './Cases/EntrySummary.vue'
import CreateRecord from './Cases/CreateRecord.vue'
import RiskDetail from './Cases/RiskDetail.vue'
import Cases from './Cases/Cases.vue'
import ActionDetail from './Actions/ActionDetail.vue'
import ContextPanel from '../Workspace/Operations/ContextPanel.vue'
import TaskForm from './Actions/TaskForm.vue'
import TaskDialog from './Shared/TaskDialog.vue'
import RenameTitle from './Shared/RenameTitle.vue'
import Related from './Cases/Related.vue'
import { canRenameRecord, date, descriptions, methods, modules, nextDeadline, normalizeSearch, recordAnchor, recordState, severityRank, states, type Module, type Option, type Options, type Entry, type Score } from './models'

const props = defineProps<{
    resource: Module; options: Options; companies: Option[]; records: Entry[]; officer: boolean
    filters: { id?: number; control?: number }; today: string
}>()
const page = usePage<{ auth: { sgsiGroup: string | null } }>()
const sgsiGroup = computed(() => page.props.auth.sgsiGroup)
const query = computed(() => new URL(page.url, location.origin).searchParams)
const cycle = computed(() => {
    const id = query.value.get('ciclo')
    return props.resource === 'risks' && id && /^[1-9]\d*$/.test(id) ? id : null
})
const creating = ref(props.resource === 'actions' && props.companies.length > 0 && query.value.has('origin_type'))
const search = ref('')
const entity = ref('')
const state = ref('')
const filtered = computed(() => !!(search.value || state.value || entity.value))
const saved = ref(false)
const originalOwner = ref<number | null>()
const config = computed(() => modules[props.resource])
const active = computed(() => props.filters.id ? props.records[0] : undefined)
const controlQuery = computed(() => props.filters.control ? '?control=' + props.filters.control : '')
function detailUrl(id: number) {
    return config.value.url + (controlQuery.value ? controlQuery.value + '&' : '?') + 'id=' + id
}
function clearFilters() {
    search.value = ''
    entity.value = ''
    state.value = ''
    document.getElementById('buscar-registro')?.focus()
}
function openTask(anchor: string) {
    if (!active.value?.manage || active.value.certification) return
    const panel = document.getElementById(anchor)
    if (panel instanceof HTMLDetailsElement) {
        panel.open = true
        panel.querySelector('summary')?.focus({ preventScroll: true })
    } else panel?.focus({ preventScroll: true })
    const target = anchor === 'evaluacion' ? panel?.querySelector('summary') : panel
    target?.scrollIntoView({ block: anchor === 'evaluacion' ? 'center' : 'start' })
}
const missingFinding = ref(false)
function openFromUrl() {
    const hash = new URL(page.url, location.origin).hash || location.hash
    const finding = props.resource === 'audits' && active.value ? recordAnchor(hash, 'hallazgo', active.value.findings) : undefined
    missingFinding.value = finding === null
    if (finding !== undefined) {
        void nextTick(() => {
            const item = document.getElementById(finding ?? 'hallazgo-no-disponible')
            item?.focus({ preventScroll: true })
            item?.scrollIntoView({ block: 'start' })
        })
    } else if (hash === '#' + config.value.anchor) openTask(config.value.anchor)
}
onMounted(() => {
    if (creating.value) document.getElementById('nombre-registro')?.focus()
    else openFromUrl()
})
watch(() => props.filters.id, openFromUrl, { flush: 'post' })
async function setCreating(show: boolean, success = false) {
    saved.value = success
    if (!show && query.value.has('origin_type')) {
        router.replace({ url: config.value.url, preserveState: true, preserveScroll: true })
    }
    creating.value = show
    await nextTick()
    document.getElementById(show ? 'nombre-registro' : 'registrar-registro')?.focus()
}
const editable = computed(() => props.records.some(item => item.manage))
const due = (item: Entry) => nextDeadline(item)?.due_on ?? item.due_on
const results = computed(() => props.records.filter(item =>
    (!entity.value || item.company === entity.value)
    && (!state.value || recordState(props.resource, item, props.today) === state.value)
    && normalizeSearch(['#' + item.id, item.name, item.owner, item.company, item.asset, item.process, item.method && methods[item.method], item.service].join(' ')).includes(normalizeSearch(search.value))
))
const scenarioId = ref<number>()
const scenario = computed(() => {
    if (props.resource !== 'risks') return
    return results.value.find(item => item.id === scenarioId.value)
        ?? results.value.find(item => item.residual && item.projected)
        ?? results.value.find(item => item.residual)
        ?? results.value[0]
})
function result(entry: Entry, score?: Score) {
    if (!score) return '—'
    return formatRisk(score.score) + ' / ' + (entry.method === 'asset' ? 80 : score.scale ** 2)
}
const styles = {
    tableContainer: { class: 'rounded-xl border border-line overflow-x-auto' },
    table: { class: 'w-full text-left', 'aria-label': config.value.title },
    bodyRow: { class: 'hover:bg-teal-50/50 focus-within:bg-teal-50/50' },
    column: {
        headerCell: { class: 'bg-soft p-3 text-xs font-semibold text-muted data-[p-sortable-column=true]:cursor-pointer focus-visible:-outline-offset-2' },
        columnHeaderContent: { class: 'flex items-center gap-1.5' }, sort: { class: '[&_svg]:size-3' },
        bodyCell: { class: 'border-t border-line px-3 py-2 tabular-nums' },
    },
}
</script>

<template>
    <Head :title="active?.name ?? config.title" />
    <div class="grid min-w-0 gap-5 [overflow-wrap:anywhere]" :key="resource">
        <Link v-if="active && cycle" :href="'/riesgos/ciclos/' + cycle + '#escenario-' + active.id" class="inline-flex items-center gap-2 justify-self-start font-medium text-brand hover:underline">
            <ArrowLeft :size="16" aria-hidden="true" /> Volver al ciclo de evaluación
        </Link>
        <Link v-else-if="active || filters.control" :preserve-state="!!active" :href="config.url + (active ? controlQuery : '')" class="inline-flex items-center gap-2 justify-self-start font-medium text-brand hover:underline">
            <ArrowLeft :size="16" aria-hidden="true" /> {{ active && filters.control ? 'Impacto del control #' + filters.control : config.title }}
        </Link>
        <p v-if="missingFinding" id="hallazgo-no-disponible" role="status" tabindex="-1" class="scroll-mt-24 rounded-lg bg-warning-soft p-3 text-warning">
            El hallazgo del enlace ya no está disponible en esta auditoría.
        </p>
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p v-if="active" class="mb-1 font-semibold text-brand">{{ active.company }} · #{{ active.id }}</p>
                <h1 class="text-[32px] leading-10 font-extrabold">{{ active?.name ?? config.title }}</h1>
                <p v-if="!active" class="ds-description"><span v-if="sgsiGroup">{{ sgsiGroup }} · </span>{{ filters.control ? 'Impacto del control #' + filters.control : config.hint }}</p>
            </div>
            <div v-if="!active" class="flex flex-wrap items-center gap-3">
                <Link v-if="resource === 'risks'" href="/riesgos/ciclos" class="inline-flex min-h-10 items-center gap-2 font-semibold text-brand hover:underline">
                    <CalendarRange :size="16" aria-hidden="true" /> Ciclos de evaluación
                </Link>
                <TButton v-if="companies.length && records.length && !creating" id="registrar-registro" aria-haspopup="dialog" @click="setCreating(true)">
                    <template #icon><Plus /></template>Registrar {{ config.singular }}
                </TButton>
            </div>
            <div v-else-if="canRenameRecord(resource, active, today)" class="flex flex-wrap items-center gap-3" :key="active.id">
                <RenameTitle :name="active.name" :action="config.url + '/' + active.id + '/titulo'" />
                <TaskDialog v-if="resource === 'risks'" :title="active.owner_position_id ? 'Cambiar cargo propietario' : 'Asignar cargo propietario'"
                    @open="originalOwner = active.owner_position_id" v-slot="{ saved: close }">
                    <TaskForm :action="'/riesgos/' + active.id + '/propietario'" submit="Guardar propietario" :disabled="!options.positions?.length" @saved="close">
                        <input type="hidden" name="previous_owner_position_id" :value="originalOwner ?? ''" />
                        <PositionField class="sm:col-span-2" label="Propietario (cargo)" :positions="options.positions ?? []" :value="originalOwner"
                            :staffed="options.staffed ?? {}" :company-id="active.company_id" />
                    </TaskForm>
                </TaskDialog>
            </div>
        </header>

        <template v-if="active">
            <EntrySummary :entry="active" :resource="resource" :today="today" @open="openTask" />
            <RiskDetail v-if="resource === 'risks'" :entry="active" :options="options" :today="today" :officer="officer" />
            <ActionDetail v-else-if="resource === 'actions'" :entry="active" :options="options" :today="today" />
            <Cases v-else :entry="active" :options="options" :officer="officer" :audit="resource === 'audits'" :today="today" />
            <ContextPanel :key="'impacto-' + resource + active.id" kind="impacto" :id="active.id" :source="resource"
                label="Mapa de impacto" :auto="query.get('panel') === 'impacto'" />
            <ContextPanel v-if="resource !== 'risks'" :key="resource + active.id" :kind="resource === 'actions' ? 'acciones' : resource === 'audits' ? 'auditorias' : 'incidentes'"
                :id="active.id" :label="resource === 'actions' ? 'Corrección, escalamiento y lecciones' : 'Lecciones aprendidas'"
                :auto="query.get('panel') === 'seguimiento'" />
            <ContextPanel v-if="resource === 'risks' && officer" :key="'excepcion-' + active.id" kind="riesgos" :id="active.id"
                label="Excepciones y compensaciones" :auto="query.has('excepcion')" />
            <Related v-if="resource !== 'audits'" :entry="active" :officer="officer" :kind="resource === 'actions' ? 'action' : resource === 'risks' ? 'risk' : 'incident'"
                :company="active.company_id" :actionable="active.actionable" />
        </template>
        <section v-else class="ds-panel @container">
            <p v-if="saved" role="status" class="mb-4 rounded-lg bg-success-soft p-3 text-success">Registro guardado.</p>
            <div v-if="records.length" class="grid min-w-0 grid-cols-1 items-end gap-4"
                :class="sgsiGroup ? '@xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]' : '@xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)_minmax(0,2fr)]'">
                <TField id="buscar-registro" label="Buscar" v-model="search" :placeholder="resource === 'risks' || resource === 'actions' ? 'Nombre, número o cargo' : 'Nombre o número'">
                    <template #icon><Search /></template>
                </TField>
                <label v-if="!sgsiGroup" class="grid min-w-0 gap-1.5 font-medium">Empresa
                    <select class="ds-input w-full min-w-0 font-normal" v-model="entity">
                        <option value="">Todas</option>
                        <option v-for="company in new Set(records.map(item => item.company))" :key="company">{{ company }}</option>
                    </select>
                </label>
                <label class="grid min-w-0 gap-1.5 font-medium">{{ config.filter }}
                    <select v-model="state" class="ds-input w-full min-w-0 font-normal">
                        <option value="">Todos</option>
                        <option v-for="item in states[resource]" :key="item">{{ item }}</option>
                    </select>
                </label>
            </div>
            <div v-if="records.length" class="my-2 flex min-h-8 flex-wrap items-center justify-between gap-2">
                <p class="ds-label" role="status">{{ results.length }} de {{ records.length }} registros</p>
                <TButton v-if="filtered" variant="ghost" size="sm" @click="clearFilters()">Limpiar filtros</TButton>
            </div>
            <section v-if="scenario" aria-label="Matriz del escenario" class="mb-6 min-w-0 border-t border-line pt-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <label class="grid min-w-0 flex-1 basis-72 gap-1.5 font-semibold">Escenario de riesgo
                        <select :value="scenario.id" class="ds-input w-full max-w-2xl min-w-0 font-normal"
                            @change="scenarioId=Number(($event.target as HTMLSelectElement).value)">
                            <option v-for="item in results" :key="item.id" :value="item.id">#{{item.id}} · {{item.name}} · {{item.company}}</option>
                        </select>
                    </label>
                    <Link preserve-state :href="detailUrl(scenario.id)" class="inline-flex min-h-11 items-center gap-2 font-semibold text-brand hover:underline">
                        Abrir escenario <ArrowRight :size="16" aria-hidden="true" />
                    </Link>
                </div>
                <TGuidedRiskMatrix v-if="scenario.method && scenario.method !== 'simple'" class="mt-4" :method="scenario.method"
                    :inherent="scenario.inherent" :residual="scenario.residual" :projected="scenario.projected" :pending="scenario.pending" />
                <TRiskMatrix v-else class="mt-4" :scale="scenario.residual?.scale ?? scenario.projected?.scale ?? scenario.inherent?.scale ?? 5"
                    :inherent="scenario.inherent" :residual="scenario.residual" :projected="scenario.projected" :pending="scenario.pending" />
            </section>
            <div v-if="!records.length">
                <h2 class="ds-title">{{ filters.control ? 'Sin riesgos visibles para este control' : 'Sin registros visibles' }}</h2>
                <p class="ds-description">{{ companies.length ? config.empty : 'Aquí aparecerán los registros que puedas consultar en tu alcance.' }}</p>
                <TButton v-if="companies.length && !creating" id="registrar-registro" class="mt-4" aria-haspopup="dialog" @click="setCreating(true)">
                    <template #icon><Plus /></template>Registrar {{ config.singular }}
                </TButton>
            </div>
            <div v-else-if="!results.length" class="rounded-xl bg-soft p-5">
                <h2 class="ds-title">Sin coincidencias</h2>
                <p class="ds-description">Prueba otro término o limpia los filtros.</p>
            </div>
            <DataTable v-else unstyled :value="results" dataKey="id" :pt="styles">
                <Column field="name" :header="config.column" sortable>
                    <template #body="{data}">
                        <Link preserve-state class="inline-block py-0.5 font-semibold text-brand hover:underline" :href="detailUrl(data.id)">{{ data.name }}</Link>
                        <p class="mt-0.5 text-xs text-muted">#{{ data.id }} · {{ data.company }}<span v-if="data.method"> · {{ methods[data.method as keyof typeof methods] }}</span><span v-if="data.owner" class="@3xl:hidden"> · {{ data.owner }}</span></p>
                        <p v-if="resource === 'risks'" class="mt-1 text-xs text-muted @3xl:hidden">Inherente {{ result(data, data.inherent) }} · Proyectado {{ result(data, data.projected) }}</p>
                        <p v-if="resource === 'actions'" class="mt-1 text-xs text-muted @3xl:hidden">{{ due(data) < data.due_on ? 'Compromiso' : 'Plazo interno' }} · {{ date(due(data)) }}</p>
                        <p v-if="resource === 'incidents'" class="mt-1 text-xs text-muted @3xl:hidden">{{ date(data.occurred_at) }} UTC</p>
                        <p v-if="filters.control" class="mt-1 text-xs">{{ data.decisions.length }} decisiones · {{ data.actions.length }} acciones</p>
                    </template>
                </Column>
                <Column v-if="resource === 'risks' || resource === 'actions'" :header="resource === 'risks' ? 'Propietario' : 'Responsable'"
                    field="owner" class="hidden @3xl:table-cell" sortable />
                <template v-if="resource === 'risks'">
                    <Column header="Inherente" field="inherent.score" class="hidden @3xl:table-cell" sortable>
                        <template #body="{data}">{{ result(data, data.inherent) }}</template>
                    </Column>
                    <Column header="Residual actual" field="residual.score" sortable>
                        <template #body="{data}">
                            <strong>{{ data.residual ? result(data, data.residual) : data.inherent ? 'Sin residual' : 'Sin evaluar' }}</strong>
                            <p v-if="data.residual" class="mt-0.5 text-xs text-muted">{{ date(data.residual.assessed_on) }}</p>
                            <TStatus v-if="data.pending" tone="warning">Verificación pendiente</TStatus>
                        </template>
                    </Column>
                    <Column header="Proyectado" field="projected.score" class="hidden @3xl:table-cell" sortable>
                        <template #body="{data}">{{ result(data, data.projected) }}</template>
                    </Column>
                </template>
                <template v-else-if="resource === 'actions'">
                    <Column header="Plazo" field="due_on" :sort-field="due" class="hidden @3xl:table-cell" sortable>
                        <template #body="{data}">
                            {{ date(due(data)) }}
                            <p v-if="due(data) < data.due_on" class="text-xs text-muted">Compromiso · Interno {{ date(data.due_on) }}</p>
                            <p v-else class="text-xs text-muted">Interno</p>
                        </template>
                    </Column>
                    <Column header="Avance" field="progress" sortable>
                        <template #body="{data}">
                            <TProgress :value="data.progress" :label="'Avance de ' + data.name" />
                            <TStatus class="mt-2" v-if="recordState('actions', data, today) === 'Vencida'" tone="danger">Vencida</TStatus>
                            <TStatus class="mt-2" v-if="data.progress === 100" tone="success">Completada</TStatus>
                        </template>
                    </Column>
                </template>
                <template v-else-if="resource === 'incidents'">
                    <Column header="Fecha" field="occurred_at" class="hidden @3xl:table-cell" sortable>
                        <template #body="{data}">{{ date(data.occurred_at) }} UTC</template>
                    </Column>
                    <Column header="Gravedad" field="severity" :sort-field="severityRank" class="hidden @3xl:table-cell" sortable>
                        <template #body="{data}">
                            <TStatus v-if="data.severity === 'critica'" tone="danger">Crítica</TStatus>
                            <span v-else>{{ descriptions[data.severity] }}</span>
                        </template>
                    </Column>
                    <Column header="Estado" field="status" sortable>
                        <template #body="{data}">
                            <TStatus :tone="data.status === 'cerrado' ? 'success' : data.status === 'en_proceso' ? 'info' : 'warning'">{{ descriptions[data.status] }}</TStatus>
                            <p class="mt-1 text-xs text-muted @3xl:hidden">Gravedad {{ descriptions[data.severity]?.toLowerCase() }}</p>
                        </template>
                    </Column>
                </template>
                <template v-else>
                    <Column header="Período" field="starts_on" sortable>
                        <template #body="{data}">
                            {{ date(data.starts_on) }} – {{ date(data.ends_on) }}
                            <p class="mt-1 text-xs text-muted">{{ recordState('audits', data, today) }}
                                <span class="@3xl:hidden"> · {{ data.findings.length }} {{ data.findings.length === 1 ? 'hallazgo' : 'hallazgos' }}</span>
                            </p>
                        </template>
                    </Column>
                    <Column header="Hallazgos" field="findings.length" class="hidden @3xl:table-cell" sortable />
                </template>
                <Column v-if="editable" header="Gestión" class="hidden @4xl:table-cell">
                    <template #body="{data}">
                        <Link v-if="data.manage" preserve-state class="inline-block py-2 font-semibold whitespace-nowrap text-brand hover:underline"
                            :href="detailUrl(data.id) + '#' + config.anchor" :aria-label="config.task + ' · ' + data.name">{{ config.task }}</Link>
                        <span v-else class="text-xs text-muted">Solo lectura</span>
                    </template>
                </Column>
            </DataTable>
        </section>
        <CreateRecord v-if="creating && companies.length && !active" :resource="resource" :companies="companies" :officer="officer"
            :options="options" :query="query" :entity="entity" :today="today" @close="setCreating(false, $event)" />
    </div>
</template>
