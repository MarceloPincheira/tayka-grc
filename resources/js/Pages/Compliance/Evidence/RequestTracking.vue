<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight, ListFilter, Search } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TProgress from '../../../Design/TProgress.vue'
import TStatus from '../../../Design/TStatus.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import type { TableOrder } from '../../../Design/tableSort'
import { documentPeriod, versionDate } from '../Documents/libraryContent'
import { stateNames, type EvidenceItem } from '../types'
import {
    approvalUntil, hasStatus, matchesRequest, ownerKey, requestAction, requestOwner,
    type Batch, type RequestFilters,
} from './requestBatches'

const props = defineProps<{
    items: EvidenceItem[]; today: string; batches: Batch[]; count: number; needsControl: boolean; corporateName: string | null
    order: TableOrder
}>()
defineEmits<{ detail: [id: number, event: MouseEvent] }>()
const search = defineModel<string>('search', { required: true })
const status = defineModel<string>('status', { required: true })
const filters = defineModel<RequestFilters>('filters', { required: true })
const expanded = ref(false)
const filtersId = useId()
const companies = computed(() => new Map(props.items.map(item => [item.company_id, item.company])))
const controls = computed(() => Array.from(new Set(props.items.map(item => item.code)))
    .sort((a, b) => a.localeCompare(b, 'es', { numeric: true })))
const owners = computed(() => new Map(props.items.map(item => [ownerKey(item), requestOwner(item)])))
const scope = computed(() => props.items.filter(item => matchesRequest(item, search.value, filters.value)))
const shortcuts = computed(() => [
    { id: 'late', label: 'Atrasadas' },
    { id: 'toReview', label: 'Por revisar', detail: 'Solicitudes que puedes revisar con tu cuenta.' },
    { id: 'upcoming', label: 'Entregas próximas', detail: 'Entregas pendientes de hoy a los próximos 7 días.' },
    { id: 'expiring', label: 'Respaldos por vencer', detail: 'Evidencias aprobadas que vencen entre hoy y los próximos 30 días.' },
].map(option => ({ ...option, count: scope.value.filter(item => hasStatus(item, option.id, props.today)).length })))
const current = computed(() => shortcuts.value.find(option => option.id === status.value))
const advanced = computed(() => {
    const f = filters.value
    return [
        f.company && companies.value.get(f.company), f.control, f.owner && owners.value.get(f.owner),
        f.from && 'Período desde ' + versionDate(f.from), f.until && 'Período hasta ' + versionDate(f.until),
        f.dueFrom && 'Plazo desde ' + versionDate(f.dueFrom), f.dueUntil && 'Plazo hasta ' + versionDate(f.dueUntil),
    ].filter(Boolean)
})
function clear() {
    filters.value = {}
    search.value = ''
    status.value = ''
}
</script>

<template>
    <div class="grid gap-3">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Prioridades de seguimiento">
            <TButton v-for="option in shortcuts" :key="option.id" size="sm" :title="option.detail"
                :aria-pressed="status === option.id" :variant="status === option.id ? 'primary' : 'secondary'"
                @click="status = status === option.id ? '' : option.id">
                {{ option.label }}
                <span class="tabular-nums" :class="{'text-danger': option.id === 'late' && option.count && status !== option.id}">{{ option.count }}</span>
            </TButton>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <div class="basis-full sm:max-w-md sm:flex-1">
                <TField id="request-search" v-model="search" type="search"
                    label="Buscar solicitud" placeholder="Título, control o responsable">
                    <template #icon><Search/></template>
                </TField>
            </div>
            <label class="grow basis-40 sm:max-w-52">Estado
                <select v-model="status">
                    <option value="">Todos</option>
                    <option value="open">Pendientes</option>
                    <option value="review">En revisión</option>
                    <option value="observed">Observadas</option>
                    <option value="approved">Aprobadas</option>
                    <option v-for="option in shortcuts" :key="option.id" :value="option.id">{{ option.label }}</option>
                </select>
            </label>
            <TButton variant="secondary" :aria-controls="filtersId" :aria-expanded="expanded" class="min-h-11" @click="expanded = !expanded">
                <template #icon><ListFilter/></template>Más filtros<span v-if="advanced.length">({{ advanced.length }})</span>
            </TButton>
            <TButton v-if="search || status || advanced.length" variant="ghost" @click="clear">Limpiar filtros</TButton>
            <p role="status" class="text-muted sm:ml-auto sm:pb-2">{{ count === 1 ? '1 solicitud' : count + ' solicitudes' }}</p>
        </div>
        <div v-show="expanded" :id="filtersId" class="ds-panel grid gap-4">
            <div class="grid gap-3" :class="corporateName && !filters.company ? 'sm:grid-cols-2' : 'sm:grid-cols-3'">
                <label v-if="!corporateName || filters.company">Empresa
                    <select v-model="filters.company">
                        <option :value="undefined">Todas</option>
                        <option v-for="[id, name] in companies" :key="id" :value="id">{{ name }}</option>
                    </select>
                </label>
                <label>Control
                    <select v-model="filters.control">
                        <option :value="undefined">Todos</option>
                        <option v-for="code in controls" :key="code" :value="code">{{ code }}</option>
                    </select>
                </label>
                <label>Responsable
                    <select v-model="filters.owner">
                        <option :value="undefined">Todos</option>
                        <option v-for="[id, name] in owners" :key="id" :value="id">{{ name }}</option>
                    </select>
                </label>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label>Período desde<input v-model="filters.from" type="date" :max="filters.until"></label>
                <label>Período hasta<input v-model="filters.until" type="date" :min="filters.from"></label>
                <label>Plazo desde<input v-model="filters.dueFrom" type="date" :max="filters.dueUntil"></label>
                <label>Plazo hasta<input v-model="filters.dueUntil" type="date" :min="filters.dueFrom"></label>
            </div>
            <p v-if="(filters.from && filters.until && filters.from > filters.until) || (filters.dueFrom && filters.dueUntil && filters.dueFrom > filters.dueUntil)" role="alert" class="text-danger">
                La fecha inicial debe ser anterior o igual a la final.
            </p>
            <p v-else class="text-sm text-muted">El período incluye las solicitudes que cubren al menos un día de ese intervalo. El plazo indica cuándo deben entregarse.</p>
        </div>
        <p v-if="!expanded && advanced.length" class="text-sm text-muted">{{ advanced.join(' · ') }}</p>
        <p v-if="current?.detail" class="text-sm text-muted">{{ current.detail }}</p>
    </div>
    <p v-if="!batches.length" class="empty">{{ items.length ? 'Sin coincidencias. Prueba otros filtros.' : needsControl ? 'Registra controles aplicables para solicitar evidencias.' : 'No tienes solicitudes para revisar.' }}</p>
    <section v-else class="ds-panel @container divide-y divide-line" aria-label="Solicitudes de evidencia">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pb-3 text-xs font-semibold text-muted @3xl:grid @3xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_7rem_7rem_10rem]">
            <TSortHeader as="div" :order column="request" label="Solicitud y responsable" />
            <TSortHeader as="div" :order column="control" label="Control y empresa" />
            <TSortHeader as="div" :order column="date" label="Plazo o vigencia" />
            <TSortHeader as="div" :order column="status" label="Estado" />
            <TSortHeader as="div" :order column="action" label="Acción" class="@3xl:text-right" />
        </div>
        <article v-for="batch in batches" :key="batch.key"
            class="grid items-center gap-3 py-3 last:pb-0 @3xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_7rem_7rem_10rem]">
            <div class="grid gap-1" :class="{ 'self-start': batch.total > 1 }">
                <h2 class="text-base leading-5">{{ batch.visible[0].title }}</h2>
                <p class="text-sm text-muted">{{ requestOwner(batch.visible[0]) }}
                    <span v-if="batch.visible[0].is_mine && batch.visible[0].owner_position_id" class="font-semibold text-brand"> · Tu cargo</span>
                </p>
                <p class="text-xs text-muted">Período · {{ documentPeriod(batch.visible[0].period_from, batch.visible[0].period_until) }}</p>
                <template v-if="batch.total > 1">
                    <p class="ds-label mt-1 tabular-nums">{{ batch.approved }} de {{ batch.total }} aprobadas
                        <span v-if="batch.visible.length < batch.total"> · {{ batch.visible.length === 1 ? '1 coincidencia' : batch.visible.length + ' coincidencias' }}</span>
                    </p>
                    <TProgress :label="'Aprobación del lote ' + batch.visible[0].title" :value="100 * batch.approved / batch.total"/>
                </template>
            </div>
            <ul class="grid gap-3 @3xl:col-span-4 @3xl:grid-cols-subgrid">
                <li v-for="row in batch.visible" :key="row.id"
                    class="flex flex-wrap items-center gap-3 border-t border-line pt-3 first:border-0 first:pt-0 @3xl:col-span-full @3xl:grid @3xl:grid-cols-subgrid">
                    <div class="min-w-0 basis-full sm:flex-1">
                        <Link v-if="row.control_url" :href="row.control_url" :title="row.control_name || undefined" :aria-label="'Abrir control ' + row.code + ' de ' + row.company">
                            {{ row.code }}<ArrowUpRight aria-hidden="true" :size="14"/>
                        </Link>
                        <strong v-else>{{ row.code }}</strong>
                        <span> · {{ row.company }}</span>
                        <p class="text-xs text-muted">{{ row.service }}</p>
                    </div>
                    <div class="text-sm tabular-nums">
                        <template v-if="approvalUntil(row)">
                            <span v-if="approvalUntil(row)! < today" class="block text-xs font-semibold text-danger">Respaldo vencido</span>
                            <span v-else class="block text-xs text-muted">Vigente hasta</span>
                            {{ versionDate(approvalUntil(row)) }}
                        </template>
                        <template v-else>
                            <span class="block text-xs text-muted @3xl:hidden">Plazo</span>
                            <time :datetime="row.due_on" :class="{ 'font-semibold text-danger': row.late }">{{ versionDate(row.due_on) }}</time>
                            <span v-if="row.late" class="block text-xs font-semibold text-danger">Atrasada</span>
                            <span v-else-if="row.due_on === today && ['open', 'observed'].includes(row.status)" class="block text-xs font-semibold text-brand">Hoy</span>
                        </template>
                    </div>
                    <TStatus class="justify-self-start" :tone="row.late ? 'danger' : row.status === 'approved' ? 'success' : row.status === 'review' ? 'info' : 'warning'">
                        {{ stateNames[row.status] }}
                    </TStatus>
                    <TButton variant="secondary" size="sm" class="ml-auto min-h-10" aria-haspopup="dialog"
                        :aria-label="'Ver detalle de solicitud ' + row.code + ' de ' + row.company + ' · ' + row.title + ' · ' + row.service + ' · ' + versionDate(row.period_from) + ' · ' + requestAction(row)"
                        @click="$emit('detail', row.id, $event)">{{ requestAction(row) }}</TButton>
                </li>
            </ul>
        </article>
    </section>
</template>
