<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { ArrowLeft, ChevronRight, Plus, Search } from 'lucide-vue-next'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TProgress from '../../Design/TProgress.vue'
import TStatus from '../../Design/TStatus.vue'
import CreateRecord from './CreateRecord.vue'
import RiskDetail from './RiskDetail.vue'
import Cases from './Cases.vue'
import ActionDetail from './ActionDetail.vue'
import Related from './Related.vue'
import { date, descriptions, modules, normalizeSearch, type Module, type Option, type Options, type Entry } from './models'

const props = defineProps<{
    resource: Module; options: Options; companies: Option[]; records: Entry[]; officer: boolean
    filters: { id?: number; control?: number }; today: string
}>()
const page = usePage()
const query = computed(() => new URL(page.url, location.origin).searchParams)
const creating = ref(query.value.has('origin_type'))
const search = ref('')
const entity = ref('')
const config = computed(() => modules[props.resource])
const active = computed(() => props.filters.id ? props.records[0] : undefined)
async function setCreating(show: boolean) {
    creating.value = show
    await nextTick()
    document.querySelector<HTMLElement>(show ? '#nuevo [name=name]' : '#registrar-registro')?.focus()
}
const results = computed(() => props.records.filter(item =>
    (!entity.value || item.company === entity.value)
    && normalizeSearch([item.id, item.name, item.owner, item.company, item.asset, item.service].join(' ')).includes(normalizeSearch(search.value))
))
const styles = {
    tableContainer: { class: 'rounded-xl border border-line overflow-x-auto' },
    table: { class: 'w-full text-left', 'aria-label': config.value.title },
    bodyRow: { class: 'hover:bg-teal-50/50 focus-within:bg-teal-50/50' },
    column: {
        headerCell: { class: 'bg-soft p-3 text-xs font-semibold text-muted data-[p-sortable-column=true]:cursor-pointer focus-visible:-outline-offset-2' },
        columnHeaderContent: { class: 'flex items-center gap-1.5' }, sort: { class: '[&_svg]:size-3' },
        bodyCell: { class: 'border-t border-line p-3 tabular-nums' },
    },
}
</script>

<template>
    <Head :title="active?.name ?? config.title" />
    <div class="grid min-w-0 gap-5 [overflow-wrap:anywhere]" :key="resource">
        <Link v-if="active || filters.control" :href="config.url" class="inline-flex items-center gap-2 justify-self-start font-medium text-brand hover:underline">
            <ArrowLeft :size="16" aria-hidden="true" /> {{ config.title }}
        </Link>
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p v-if="active" class="mb-1 font-semibold text-brand">{{ active.company }} · #{{ active.id }}</p>
                <h1 class="text-[32px] leading-10 font-extrabold">{{ active?.name ?? config.title }}</h1>
                <p v-if="!active" class="ds-description">{{ filters.control ? 'Impacto del control #' + filters.control : config.hint }}</p>
                <p v-else-if="active.owner" class="ds-description">{{ resource === 'risks' ? 'Propietario (cargo)' : 'Responsable (cargo)' }} · {{ active.owner }}</p>
            </div>
            <TButton v-if="!active && !creating && companies.length" id="registrar-registro" @click="setCreating(true)">
                <template #icon><Plus /></template>Registrar {{ config.singular }}
            </TButton>
            <TStatus v-if="active && !active.manage" tone="neutral">Solo lectura</TStatus>
        </header>

        <template v-if="active">
            <RiskDetail v-if="resource === 'risks'" :entry="active" :options="options" :today="today" :officer="officer" />
            <ActionDetail v-else-if="resource === 'actions'" :entry="active" :options="options" :today="today" />
            <Cases v-else :entry="active" :options="options" :officer="officer" :audit="resource === 'audits'" :today="today" />
            <Related v-if="resource !== 'audits'" :entry="active" :officer="officer" :kind="resource === 'actions' ? 'action' : resource === 'risks' ? 'risk' : 'incident'"
                :company="active.company_id" :actionable="active.actionable" />
        </template>
        <template v-else>
            <CreateRecord v-if="creating && companies.length" :resource="resource" :companies="companies" :officer="officer"
                :options="options" :query="query" @close="setCreating(false)" />
            <section class="ds-panel @container">
                <div class="mb-5 grid min-w-0 grid-cols-1 items-end gap-4 @xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <TField label="Buscar" v-model="search" :placeholder="resource === 'risks' || resource === 'actions' ? 'Nombre, número o cargo' : 'Nombre o número'">
                        <template #icon><Search /></template>
                    </TField>
                    <label class="grid min-w-0 gap-1.5 font-medium">Empresa
                        <select class="ds-input w-full min-w-0" v-model="entity">
                            <option value="">Todas</option>
                            <option v-for="company in new Set(records.map(item => item.company))" :key="company">{{ company }}</option>
                        </select>
                    </label>
                    <TButton v-if="search || entity" variant="ghost" class="justify-self-start" @click="search = ''; entity = ''">Limpiar filtros</TButton>
                </div>
                <p class="ds-label mb-3" role="status">{{ results.length }} de {{ records.length }} registros</p>
                <DataTable unstyled :value="results" dataKey="id" :pt="styles">
                    <Column field="name" :header="resource === 'risks' ? 'Escenario' : 'Registro'" sortable>
                        <template #body="{data}">
                            <Link class="font-semibold text-brand hover:underline" :href="config.url + '?id=' + data.id">{{ data.name }}</Link>
                            <p class="mt-1 text-xs text-muted">#{{ data.id }} · {{ data.company }} {{ data.owner && ' · ' + data.owner }}</p>
                            <p v-if="resource === 'risks'" class="mt-1 text-xs text-muted @3xl:hidden">Inherente {{ data.inherent?.score ?? '—' }} · Proyectado {{ data.projected?.score ?? '—' }}</p>
                            <p v-if="resource === 'actions'" class="mt-1 text-xs text-muted @3xl:hidden">Plazo · {{ date(data.due_on) }}</p>
                            <p v-if="filters.control" class="mt-1 text-xs">{{ data.decisions.length }} decisiones · {{ data.actions.length }} acciones</p>
                        </template>
                    </Column>
                    <template v-if="resource === 'risks'">
                        <Column header="Inherente" field="inherent.score" class="hidden @3xl:table-cell" sortable>
                            <template #body="{data}">{{ data.inherent?.score ?? '—' }}</template>
                        </Column>
                        <Column header="Residual actual" field="residual.score" sortable>
                            <template #body="{data}">
                                <strong>{{ data.residual?.score ?? 'Sin evaluar' }}</strong>
                                <p v-if="data.residual" class="my-1 text-xs text-muted">{{ date(data.residual.assessed_on) }}</p>
                                <TStatus v-if="data.pending" tone="warning">Verificación pendiente</TStatus>
                            </template>
                        </Column>
                        <Column header="Proyectado" field="projected.score" class="hidden @3xl:table-cell" sortable>
                            <template #body="{data}">{{ data.projected?.score ?? '—' }}</template>
                        </Column>
                    </template>
                    <template v-else-if="resource === 'actions'">
                        <Column header="Plazo interno" field="due_on" class="hidden @3xl:table-cell" sortable>
                            <template #body="{data}">{{ date(data.due_on) }}</template>
                        </Column>
                        <Column header="Avance" field="progress" sortable>
                            <template #body="{data}">
                                <TProgress :value="data.progress" :label="'Avance de ' + data.name" />
                                <TStatus class="mt-2" v-if="data.progress < 100 && data.due_on < today" tone="danger">Vencida</TStatus>
                            </template>
                        </Column>
                    </template>
                    <template v-else-if="resource === 'incidents'">
                        <Column header="Fecha" field="occurred_at" class="hidden @3xl:table-cell" sortable>
                            <template #body="{data}">{{ date(data.occurred_at) }}</template>
                        </Column>
                        <Column header="Estado" field="status" sortable>
                            <template #body="{data}"><TStatus :tone="data.status === 'cerrado' ? 'success' : 'warning'">{{ descriptions[data.status] }}</TStatus>
                                <p class="mt-1 text-xs text-muted">Gravedad {{ descriptions[data.severity]?.toLowerCase() }}</p></template>
                        </Column>
                    </template>
                    <template v-else>
                        <Column header="Período" field="starts_on" sortable>
                            <template #body="{data}">{{ date(data.starts_on) }} – {{ date(data.ends_on) }}<p class="text-xs text-muted">{{ data.findings.length }} hallazgos</p></template>
                        </Column>
                    </template>
                    <Column class="w-10"><template #body="{ data }"><Link :aria-label="'Ver detalle de ' + data.name" :href="config.url + '?id=' + data.id" class="block text-brand"><ChevronRight :size="18"/></Link></template></Column>
                    <template #empty><p class="p-5 text-center text-muted">{{ records.length ? 'Sin coincidencias. Prueba otro filtro.' : 'No hay registros visibles en este alcance.' }}</p></template>
                </DataTable>
            </section>
        </template>
    </div>
</template>
