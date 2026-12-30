<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3'
import { ChevronRight, Filter, Link2 } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TSortHeader from '../../Design/TSortHeader.vue'
import TStatus from '../../Design/TStatus.vue'
import type { TableOrder } from '../../Design/tableSort'
import PageTitle from './Shared/PageTitle.vue'
import Pager from './Shared/Pager.vue'
import { changeValue, correlationQuery, reasonLabel, reasons, resultLabel, type SystemEvent } from './systemEvents'
import type { Pagination } from './types'

type Filters = {
    actor: number | null
    event: string | null
    type: string | null
    object: string | null
    request_id: string | null
    reason: string | null
    result: string | null
    sort: string | null
    direction: string | null
}
const props = defineProps<{ rows: Pagination<SystemEvent>; filters: Filters; canInspect: boolean }>()
const path = '/bitacora/sistema'
const form = useForm({
    actor: String(props.filters.actor ?? ''),
    event: props.filters.event ?? '',
    type: props.filters.type ?? '',
    object: props.filters.object ?? '',
    request_id: props.filters.request_id ?? '',
    reason: props.filters.reason ?? '',
    result: props.filters.result ?? '',
    sort: props.filters.sort ?? '',
    direction: props.filters.direction ?? '',
})
const headers = { occurred_at: 'Fecha y hora', actor: 'Autor', event: 'Operación', object: 'Objeto', result: 'Resultado', reason: 'Señal' }
const grid = 'xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1fr)_7.5rem_minmax(0,1.2fr)]'
const dateTime = new Intl.DateTimeFormat('es-CL', { dateStyle: 'medium', timeStyle: 'medium' })
const order: TableOrder = {
    direction: key => props.filters.sort !== key ? 'none' : props.filters.direction === 'desc' ? 'descending' : 'ascending',
    toggle(key) {
        const direction = order.direction(key) === 'ascending' ? 'desc' : 'asc'
        router.get(path, { ...props.filters, page: 1, sort: key, direction }, { preserveScroll: true })
    },
}

function applyFilters() {
    form.transform(data => Object.fromEntries(Object.entries(data).filter(([, value]) => value.trim() !== '')))
        .get(path, { preserveScroll: true })
}

function follow(requestId: string | null) {
    const query = correlationQuery(requestId)
    if (query) router.get(path, query, { preserveScroll: true })
}
</script>

<template>
    <PageTitle title="Eventos del sistema" description="Investiga cambios y solicitudes. Una señal indica qué conviene revisar.">
        <Link href="/bitacora" class="font-semibold text-brand hover:underline">Volver a la bitácora</Link>
    </PageTitle>
    <section class="ds-panel min-w-0" aria-label="Investigación de eventos">
        <form class="mb-5 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4" @submit.prevent="applyFilters">
            <TField label="ID de usuario" v-model="form.actor" :error="form.errors.actor" inputmode="numeric" pattern="[1-9][0-9]*" />
            <TField label="Operación" v-model="form.event" :error="form.errors.event" placeholder="Ej. data.update" maxlength="120" type="search" />
            <TField label="Tipo de objeto" v-model="form.type" :error="form.errors.type" placeholder="Ej. actions" maxlength="255" type="search" />
            <TField label="ID del objeto" v-model="form.object" :error="form.errors.object" maxlength="512" />
            <TField label="Correlación" v-model="form.request_id" :error="form.errors.request_id" placeholder="ID de la solicitud" maxlength="36" />
            <div class="grid min-w-0 gap-1.5">
                <label for="system-reason" class="ds-label">Señal de revisión</label>
                <select id="system-reason" v-model="form.reason" class="ds-input min-w-0">
                    <option value="">Todas</option>
                    <option value="review">Con señal</option>
                    <option v-for="(label, code) in reasons" :key="code" :value="code">{{ label }}</option>
                    <option v-if="filters.reason && filters.reason !== 'review' && !Object.hasOwn(reasons, filters.reason)" :value="filters.reason">{{ filters.reason }}</option>
                </select>
            </div>
            <div class="grid min-w-0 gap-1.5">
                <label for="system-result" class="ds-label">Resultado</label>
                <select id="system-result" v-model="form.result" class="ds-input min-w-0">
                    <option value="">Todos</option>
                    <option value="ok">Correcto</option>
                    <option value="denied">Denegado</option>
                    <option value="failed">Fallido</option>
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <TButton type="submit" :loading="form.processing"><template #icon><Filter/></template>Filtrar</TButton>
                <Link :href="path" preserve-scroll class="py-2 text-sm font-semibold text-brand hover:underline">Limpiar filtros</Link>
            </div>
        </form>
        <p v-if="filters.request_id" class="mb-4 rounded-lg bg-soft p-3 text-sm wrap-anywhere" role="status">
            Correlación de la solicitud <strong>{{ filters.request_id }}</strong>
        </p>
        <p v-if="!rows.data.length" class="py-6 text-center text-muted" role="status">Sin eventos para los filtros elegidos.</p>
        <div v-else class="ds-label flex flex-wrap gap-3 rounded-t-lg bg-soft px-3 py-3 xl:grid" :class="grid">
            <TSortHeader v-for="(label, key) in headers" :key="key" as="div" :label :column="key" :order />
        </div>
        <details v-for="row in rows.data" :key="row.id" class="group border-t border-line">
            <summary :class="grid" class="grid cursor-pointer list-none items-center gap-3 px-3 py-3 text-sm wrap-anywhere hover:bg-soft group-open:bg-soft sm:grid-cols-2 [&::-webkit-details-marker]:hidden">
                <time :datetime="row.occurred_at" class="flex items-center gap-1.5 text-xs text-muted tabular-nums">
                    <ChevronRight aria-hidden="true" :size="16" class="shrink-0 text-brand group-open:rotate-90"/>
                    {{ dateTime.format(new Date(row.occurred_at)) }}
                </time>
                <span>
                    {{ row.actor ?? (row.actor_id ? 'Cuenta' : 'Sin cuenta atribuida') }}
                    <span v-if="row.actor_id" class="text-xs text-muted">#{{ row.actor_id }}</span>
                </span>
                <strong>{{ row.event }}</strong>
                <span>{{ row.object_type }}<template v-if="row.object_id !== null"> · {{ row.object_id }}</template></span>
                <TStatus class="justify-self-start" :tone="row.result === 'ok' ? 'success' : row.result === 'failed' ? 'danger' : 'warning'">
                    {{ resultLabel(row.result) }}
                </TStatus>
                <span v-if="row.reason" class="font-semibold text-warning">{{ reasonLabel(row.reason) }}</span>
                <span v-else class="text-xs text-muted">Sin señal</span>
            </summary>
            <div class="mb-3 grid gap-4 rounded-b-lg bg-soft p-4 text-sm wrap-anywhere">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="mr-auto font-semibold">Evento #{{ row.id }}</h2>
                    <TButton v-if="row.request_id && filters.request_id !== row.request_id" variant="secondary" size="sm" @click="follow(row.request_id)">
                        <template #icon><Link2/></template>Seguir correlación
                    </TButton>
                    <TButton v-if="row.object_id" variant="ghost" size="sm" @click="router.get(path, { type: row.object_type, object: row.object_id }, { preserveScroll: true })">
                        Ver historial del objeto
                    </TButton>
                </div>
                <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div><dt class="text-xs text-muted">Fecha y hora con zona</dt><dd>{{ row.occurred_at }}</dd></div>
                    <div><dt class="text-xs text-muted">Origen</dt><dd>{{ row.source }}</dd></div>
                    <div><dt class="text-xs text-muted">Correlación</dt><dd>{{ row.request_id ?? 'Sin correlación' }}</dd></div>
                    <div v-if="row.reason"><dt class="text-xs text-muted">Señal de revisión</dt><dd>{{ row.reason }}</dd></div>
                    <div><dt class="text-xs text-muted">Resultado técnico</dt><dd>{{ row.result }}</dd></div>
                    <div v-if="row.db_role"><dt class="text-xs text-muted">Rol de conexión</dt><dd>{{ row.db_role }}</dd></div>
                    <div v-if="row.details?.job_id"><dt class="text-xs text-muted">ID de la tarea</dt><dd>{{ row.details.job_id }}</dd></div>
                    <div v-if="row.details?.operation"><dt class="text-xs text-muted">Operación de negocio</dt><dd>{{ row.details.operation }}</dd></div>
                    <div v-if="row.details?.method"><dt class="text-xs text-muted">Método</dt><dd>{{ row.details.method }}</dd></div>
                    <div v-if="row.details?.status"><dt class="text-xs text-muted">Estado HTTP</dt><dd>{{ row.details.status }}</dd></div>
                </dl>
                <p v-if="!canInspect" class="text-muted">El detalle de los cambios está reservado al OSI.</p>
                <div v-else-if="row.details?.changes && Object.keys(row.details.changes).length">
                    <h3 class="mb-2 font-semibold">Cambios registrados</h3>
                    <ul aria-label="Cambios registrados" class="divide-y divide-line rounded-lg border border-line bg-white">
                        <li v-for="(change, field) in row.details.changes" :key="field" class="grid gap-2 p-3 sm:grid-cols-3">
                            <strong>{{ field }}</strong>
                            <span v-if="'redacted' in change" class="text-muted sm:col-span-2">Valor reservado</span>
                            <template v-else>
                                <span><span class="mr-2 text-xs text-muted">Antes</span> {{ changeValue(change, 'before') }}</span>
                                <span><span class="mr-2 text-xs text-muted">Después</span> {{ changeValue(change, 'after') }}</span>
                            </template>
                        </li>
                    </ul>
                </div>
            </div>
        </details>
        <Pager :page="rows"/>
    </section>
</template>
