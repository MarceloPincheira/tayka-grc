<script setup lang="ts">
import { useForm, Link, router } from '@inertiajs/vue3'
import { ChevronRight, Filter } from 'lucide-vue-next'
import TSortHeader from '../../Design/TSortHeader.vue'
import type { TableOrder } from '../../Design/tableSort'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import PageTitle from './Shared/PageTitle.vue'
import Pager from './Shared/Pager.vue'
import { dateTime, type Pagination } from './types'

type Entry = { id: number; actor: string; user_id: number; event: string; object_type: string; object_id: string; result: string; created_at: string; changes?: string }
const props = defineProps<{ rows: Pagination<Entry>; filters: { event?: string; actor?: number; object?: string; type?: string; sort?: string; direction?: string } }>()
const form = useForm({event: props.filters.event ?? '', actor: String(props.filters.actor ?? ''), object: props.filters.object ?? '', type: props.filters.type ?? '',
    sort: props.filters.sort ?? '', direction: props.filters.direction ?? '' })
const headers = { created_at: 'Fecha y hora', actor: 'Autor', event: 'Evento', object: 'Objeto', result: 'Resultado' }
const order: TableOrder = {
    direction: column => props.filters.sort !== column ? 'none' : props.filters.direction === 'desc' ? 'descending' : 'ascending',
    toggle(column) {
        form.sort = column
        form.direction = order.direction(column) === 'ascending' ? 'desc' : 'asc'
        router.get('/bitacora', { ...props.filters, sort: column, direction: form.direction }, {
            preserveScroll: true, preserveState: true,
        })
    },
}
const columns = 'md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1.3fr)_minmax(0,1fr)_7rem]'

function filterBy(field: 'event' | 'actor', value: string | number) {
    form[field] = String(value)
    form.get('/bitacora')
}
function history(row: Entry) {
    router.get('/bitacora', { type: row.object_type, object: row.object_id })
}
function detail(changes: string) {
    try {
        const parsed = JSON.parse(changes)
        return parsed && Object.keys(parsed).length ? JSON.stringify(parsed, null, 2) : 'Sin datos adicionales.'
    } catch {
        return changes
    }
}
</script>
<template>
    <PageTitle title="Bitácora" :description="filters.type && filters.object
        ? 'Historial de ' + filters.type + ' · ' + filters.object
        : 'Consulta eventos por autor, operación u objeto.'">
        <div class="flex flex-wrap gap-4">
            <Link v-if="filters.type && filters.object" href="/bitacora" class="font-semibold text-brand">Ver todas las operaciones</Link>
            <Link href="/bitacora/sistema" class="font-semibold text-brand hover:underline">Eventos del sistema</Link>
        </div>
    </PageTitle>
    <section class="ds-panel">
        <form @submit.prevent="form.get('/bitacora')" class="mb-5 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr_1fr_auto]">
            <TField label="Evento" v-model="form.event" placeholder="Ej. inventory.view" maxlength="80" type="search" />
            <TField label="ID de usuario" v-model="form.actor" inputmode="numeric" pattern="[0-9]+" />
            <TField label="Tipo de objeto" v-model="form.type" maxlength="255" type="search" />
            <TField label="ID del objeto" v-model="form.object" maxlength="100"/>
            <div class="flex flex-wrap items-center gap-3">
                <TButton type="submit" :loading="form.processing"><template #icon><Filter/></template>Filtrar</TButton>
                <Link href="/bitacora" class="px-2 py-3 font-semibold text-brand">Limpiar filtros</Link>
            </div>
        </form>
        <p v-if="!rows.data.length" class="py-6 text-center text-muted">Sin registros para los filtros elegidos.</p>
        <div v-else :class="columns" class="ds-label flex flex-wrap gap-3 rounded-t-lg bg-soft px-3 py-3 md:grid">
            <TSortHeader v-for="(label,key) in headers" :key="key" as="div" :label :column="key" :order />
        </div>
        <details v-for="row in rows.data" :key="row.id" class="group border-t border-line">
            <summary :class="columns" class="grid items-center gap-3 px-3 py-3 wrap-anywhere hover:bg-soft group-open:bg-soft sm:grid-cols-2">
                <time class="flex items-center gap-1.5 text-xs text-muted">
                    <ChevronRight aria-hidden="true" :size="16" class="shrink-0 text-brand group-open:rotate-90"/>{{ dateTime(row.created_at) }}
                </time>
                <span>{{ row.actor ?? 'Sistema' }} <span v-if="row.user_id" class="text-xs text-muted">#{{ row.user_id }}</span></span>
                <strong>{{ row.event }}</strong>
                <span class="text-muted">{{ row.object_type }} · {{ row.object_id }}</span>
                <TStatus class="justify-self-start" :tone="row.result==='ok'?'success':'warning'">{{ row.result==='ok'?'Registrado':'Revisar' }}</TStatus>
            </summary>
            <div class="mb-3 rounded-b-lg bg-soft px-4 pb-4">
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <h2 class="mr-auto font-semibold">Detalle de la operación #{{ row.id }}</h2>
                    <TButton v-if="row.user_id" size="sm" variant="ghost" @click="filterBy('actor',row.user_id)">Filtrar por autor</TButton>
                    <TButton size="sm" variant="ghost" @click="filterBy('event',row.event)">Filtrar por evento</TButton>
                    <TButton size="sm" variant="ghost" @click="history(row)">Ver historial del objeto</TButton>
                </div>
                <pre v-if="row.changes" class="max-h-64 overflow-auto rounded-lg border border-line bg-white p-3 text-xs whitespace-pre-wrap wrap-anywhere">{{ detail(row.changes) }}</pre>
                <p v-else class="text-sm text-muted">Tu permiso incluye los datos del evento. El detalle del cambio está reservado al OSI.</p>
            </div>
        </details>
        <Pager :page="rows"/>
    </section>
</template>
