<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ArrowLeft, CalendarRange, Plus, Search } from 'lucide-vue-next'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import TButton from '../../Design/TButton.vue'
import PositionField from '../../Design/PositionField.vue'
import TField from '../../Design/TField.vue'
import TProgress from '../../Design/TProgress.vue'
import RiskDistribution from './Cases/RiskDistribution.vue'
import { formatRisk } from '../../Design/guidedRisk'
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
const page = usePage<{ auth: { corporateName: string | null } }>()
const corporateName = computed(() => page.props.auth.corporateName)
const query = computed(() => new URL(page.url, location.origin).searchParams)
const cycle = computed(() => {
    const id = query.value.get('ciclo')
    return props.resource === 'risks' && id && /^[1-9]\d*$/.test(id) ? id : null
})
const creating = ref(props.resource === 'actions' && props.companies.length > 0 && query.value.has('origin_type'))
const search = ref('')
const initialCompany = props.resource === 'risks' ? Number(query.value.get('company')) : 0
const entity = ref<number | ''>(Number.isSafeInteger(initialCompany) && initialCompany > 0 ? initialCompany : '')
const entities = computed(() => new Map(props.records.map(item => [item.company_id, item.company])))
const showCompanies = computed(() => !corporateName.value || !!entity.value)
const selectedScale = ref(query.value.get('escala') ?? '')
const fromFilteredPanel = query.value.get('desde') === 'panel'
const sortField = ref<string>()
const sortOrder = ref<number>()
const state = ref('')
const evaluationState = ref<HTMLSelectElement>()
const list = ref<HTMLElement>()
const availableHeight = ref(0)
// Al acortar la tabla se conserva solo la parte de la página que ya estaba a la vista.
watch(state, value => {
    availableHeight.value = value && evaluationState.value && list.value
        ? Math.max(0, window.innerHeight - list.value.getBoundingClientRect().top) : 0
})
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
    if (evaluationState.value) evaluationState.value.focus({ preventScroll: true })
    else document.getElementById('buscar-registro')?.focus({ preventScroll: true })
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
const scopedResults = computed(() => props.records.filter(item =>
    (!entity.value || item.company_id === entity.value)
    && normalizeSearch(['#' + item.id, item.name, item.owner, item.company, item.asset, item.process, item.method && methods[item.method], item.service].join(' ')).includes(normalizeSearch(search.value))
))
const results = computed(() => state.value
    ? scopedResults.value.filter(item => recordState(props.resource, item, props.today) === state.value)
    : scopedResults.value)
const maximum = (entry: Entry, score: Score) => entry.method === 'asset' ? 80 : score.scale ** 2
const relative = (entry: Entry, score?: Score) => score ? score.score / maximum(entry, score) : null
const rows = computed(() => props.resource !== 'risks' ? results.value : results.value.map(entry => ({
    ...entry,
    priority: {
        inherent: relative(entry, entry.inherent),
        residual: relative(entry, entry.residual),
        projected: relative(entry, entry.projected),
    },
})))
function result(entry: Entry, score?: Score) {
    if (!score) return '—'
    return formatRisk(score.score) + ' / ' + maximum(entry, score)
}
const management = (item: Entry) => (item.manage ? config.value.task : 'Solo lectura') + ' · ' + item.name
const styles = {
    tableContainer: { class: 'rounded-xl border border-line overflow-x-auto' },
    table: { class: 'w-full text-left', 'aria-label': config.value.title },
    thead: { class: '@max-4xl:table-caption @max-4xl:bg-soft' },
    headerRow: { class: '@max-4xl:flex @max-4xl:flex-wrap @max-4xl:p-1' },
    bodyRow: { class: 'hover:bg-teal-50/50 focus-within:bg-teal-50/50' },
    column: {
        headerCell: { class: '@max-4xl:block @max-4xl:px-2 @max-4xl:py-2 bg-soft p-3 text-xs font-semibold text-muted data-[p-sortable-column=true]:cursor-pointer focus-visible:-outline-offset-2' },
        columnHeaderContent: { class: 'flex items-center gap-1.5 [overflow-wrap:normal]' }, sort: { class: '[&_svg]:size-3' },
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
                <p v-if="!active" class="ds-description"><span v-if="corporateName">{{ corporateName }} · </span>{{ filters.control ? 'Impacto del control #' + filters.control : config.hint }}</p>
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
            <ContextPanel v-if="!active.certification" :key="'impacto-' + resource + active.id" kind="impacto" :id="active.id" :source="resource"
                label="Mapa de impacto" :auto="query.get('panel') === 'impacto'" />
            <ContextPanel v-if="!active.certification && resource !== 'risks'" :key="resource + active.id" :kind="resource === 'actions' ? 'acciones' : resource === 'audits' ? 'auditorias' : 'incidentes'"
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
                :class="{
                    '@xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]': resource === 'risks' ? showCompanies : !showCompanies,
                    '@xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)_minmax(0,2fr)]': resource !== 'risks' && showCompanies,
                }">
                <TField id="buscar-registro" label="Buscar" v-model="search" :placeholder="resource === 'risks' || resource === 'actions' ? 'Nombre, número o cargo' : 'Nombre o número'">
                    <template #icon><Search /></template>
                </TField>
                <label v-if="showCompanies" class="grid min-w-0 gap-1.5 font-medium">Empresa
                    <select class="ds-input w-full min-w-0 font-normal" v-model="entity">
                        <option value="">Todas</option>
                        <option v-if="entity && !entities.has(entity)" :value="entity">Empresa sin registros visibles</option>
                        <option v-for="[id, name] in entities" :key="id" :value="id">{{ name }}</option>
                    </select>
                </label>
                <label v-if="resource !== 'risks'" class="grid min-w-0 gap-1.5 font-medium">{{ config.filter }}
                    <select v-model="state" class="ds-input w-full min-w-0 font-normal">
                        <option value="">Todos</option>
                        <option v-for="item in states[resource]" :key="item">{{ item }}</option>
                    </select>
                </label>
            </div>
            <div v-if="records.length && resource !== 'risks'" class="my-2 flex min-h-8 flex-wrap items-center justify-between gap-2">
                <p class="ds-label" role="status">{{ results.length }} de {{ records.length }} registros</p>
                <TButton v-if="filtered" variant="ghost" size="sm" @click="clearFilters()">Limpiar filtros</TButton>
            </div>
            <template v-if="resource === 'risks' && records.length">
                <p v-if="fromFilteredPanel" class="mt-3 text-sm text-muted">
                    Esta matriz muestra datos vigentes. Los filtros de país, alcance, período y umbral del panel solo se aplican en Resumen.
                </p>
                <RiskDistribution v-model:selected="selectedScale" class="mt-5" :records :results="scopedResults" :detail-url="detailUrl" />
                <div class="mb-3 flex flex-wrap items-end justify-between gap-3 border-t border-line pt-4">
                    <div>
                        <h2 class="ds-title">Escenarios registrados</h2>
                        <p class="mt-1 text-xs text-muted">Los puntajes se ordenan por porcentaje del máximo de cada escala.</p>
                        <p class="ds-label mt-1" role="status">{{ results.length }} de {{ records.length }} registros</p>
                    </div>
                    <div class="flex flex-wrap items-end gap-2">
                        <label class="grid min-w-0 gap-1.5 font-medium">{{ config.filter }}
                            <select ref="evaluationState" v-model="state" class="ds-input min-w-44 font-normal">
                                <option value="">Todos</option>
                                <option v-for="item in states.risks" :key="item">{{ item }}</option>
                            </select>
                        </label>
                        <TButton :class="{ invisible: !filtered }" :disabled="!filtered" variant="ghost" size="sm" @click="clearFilters()">Limpiar filtros</TButton>
                    </div>
                </div>
            </template>
            <div v-if="!records.length">
                <h2 class="ds-title">{{ filters.control ? 'Sin riesgos visibles para este control' : 'Sin registros visibles' }}</h2>
                <p class="ds-description">{{ companies.length ? config.empty : 'Aquí aparecerán los registros que puedas consultar en tu alcance.' }}</p>
                <TButton v-if="companies.length && !creating" id="registrar-registro" class="mt-4" aria-haspopup="dialog" @click="setCreating(true)">
                    <template #icon><Plus /></template>Registrar {{ config.singular }}
                </TButton>
            </div>
            <div v-else ref="list" class="min-w-0 [overflow-anchor:none]" :style="{ minHeight: availableHeight ? availableHeight + 'px' : undefined }">
                <div v-if="!results.length" class="rounded-xl bg-soft p-5">
                    <h2 class="ds-title">Sin coincidencias</h2>
                    <p class="ds-description">Prueba otro término o limpia los filtros.</p>
                </div>
                <DataTable v-else unstyled :value="rows" v-model:sort-field="sortField" v-model:sort-order="sortOrder" dataKey="id" :pt="styles">
                    <Column field="name" :header="config.column" sortable>
                        <template #body="{data}">
                            <Link preserve-state class="inline-block py-0.5 font-semibold text-brand hover:underline" :href="detailUrl(data.id)">{{ data.name }}</Link>
                            <p class="mt-0.5 text-xs text-muted">#{{ data.id }} · {{ data.company }}<span v-if="data.method"> · {{ methods[data.method as keyof typeof methods] }}</span><span v-if="data.owner" class="@3xl:hidden"> · {{ data.owner }}</span></p>
                            <p v-if="resource === 'risks'" class="mt-1 text-xs text-muted @3xl:hidden">Inherente {{ result(data, data.inherent) }} · Proyectado {{ result(data, data.projected) }}</p>
                            <p v-if="resource === 'actions'" class="mt-1 text-xs text-muted @3xl:hidden">{{ due(data) < data.due_on ? 'Compromiso' : 'Plazo interno' }} · {{ date(due(data)) }}</p>
                            <p v-if="resource === 'incidents'" class="mt-1 text-xs text-muted @3xl:hidden">{{ date(data.occurred_at) }} UTC</p>
                            <p v-if="editable" class="mt-1 text-xs @4xl:hidden">
                                <Link v-if="data.manage" preserve-state class="inline-block py-1 font-semibold text-brand hover:underline"
                                    :href="detailUrl(data.id) + '#' + config.anchor" :aria-label="config.task + ' · ' + data.name">{{ config.task }}</Link>
                                <span v-else class="text-muted">Solo lectura</span>
                            </p>
                            <p v-if="filters.control" class="mt-1 text-xs">{{ data.decisions.length }} decisiones · {{ data.actions.length }} acciones</p>
                        </template>
                    </Column>
                    <Column v-if="resource === 'risks' || resource === 'actions'" :header="resource === 'risks' ? 'Propietario' : 'Responsable'"
                        field="owner" body-class="hidden @3xl:table-cell" sortable />
                    <template v-if="resource === 'risks'">
                        <Column header="Inherente" field="inherent.score" sort-field="priority.inherent" body-class="hidden @3xl:table-cell" sortable>
                            <template #body="{data}">{{ result(data, data.inherent) }}</template>
                        </Column>
                        <Column header="Residual actual" field="residual.score" sort-field="priority.residual" sortable>
                            <template #body="{data}">
                                <strong>{{ data.residual ? result(data, data.residual) : data.inherent ? 'Sin residual' : 'Sin evaluar' }}</strong>
                                <p v-if="data.residual" class="mt-0.5 text-xs text-muted">{{ date(data.residual.assessed_on) }}</p>
                                <TStatus v-if="data.pending" tone="warning">Verificación pendiente</TStatus>
                            </template>
                        </Column>
                        <Column header="Proyectado" field="projected.score" sort-field="priority.projected" body-class="hidden @3xl:table-cell" sortable>
                            <template #body="{data}">{{ result(data, data.projected) }}</template>
                        </Column>
                    </template>
                    <template v-else-if="resource === 'actions'">
                        <Column header="Plazo" field="due_on" :sort-field="due" body-class="hidden @3xl:table-cell" sortable>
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
                        <Column header="Fecha" field="occurred_at" body-class="hidden @3xl:table-cell" sortable>
                            <template #body="{data}">{{ date(data.occurred_at) }} UTC</template>
                        </Column>
                        <Column header="Gravedad" field="severity" :sort-field="severityRank" body-class="hidden @3xl:table-cell" sortable>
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
                        <Column header="Hallazgos" field="findings.length" body-class="hidden @3xl:table-cell" sortable />
                    </template>
                    <Column v-if="editable" header="Gestión" field="manage" :sort-field="management" body-class="hidden @4xl:table-cell" sortable>
                        <template #body="{data}">
                            <Link v-if="data.manage" preserve-state class="inline-block py-2 font-semibold whitespace-nowrap text-brand hover:underline"
                                :href="detailUrl(data.id) + '#' + config.anchor" :aria-label="config.task + ' · ' + data.name">{{ config.task }}</Link>
                            <span v-else class="text-xs text-muted">Solo lectura</span>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>
        <CreateRecord v-if="creating && companies.length && !active" :resource="resource" :companies="companies" :officer="officer"
            :options="options" :query="query" :entity="entity" :today="today" @close="setCreating(false, $event)" />
    </div>
</template>
