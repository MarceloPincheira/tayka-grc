<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight, CalendarDays, CheckCircle2, ChevronLeft, ChevronRight, Inbox } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import PageTitle from './Shared/PageTitle.vue'
import { calendarDate } from './types'
import { civilDate, filterTasks, groupTasks, period, shiftPeriod, weekOffset, type CalendarMode, type WorkItem } from './workCalendar'

const props = defineProps<{ items: WorkItem[]; today: string }>()
const modes = { agenda: 'Agenda', week: 'Semana', month: 'Mes' }
const kinds = {
    training: 'Capacitación pendiente', operational_review: 'Revisión de seguimiento',
    action: 'Acción asignada', submit: 'Entregar evidencia', review: 'Revisar evidencia',
    extension: 'Resolver prórroga', read: 'Confirmar lectura', approve: 'Aprobar documento',
}
const mode = ref<CalendarMode | 'agenda'>('agenda')
const anchor = ref(props.today)
const query = ref('')
const kind = ref<WorkItem['kind'] | ''>('')
const options = computed(() => Object.entries(kinds).filter(([key]) => props.items.some(item => item.kind === key)))
const filtered = computed(() => Boolean(query.value.trim() || kind.value))
const matches = computed(() => filterTasks(props.items, query.value, kind.value))
const groups = computed(() => groupTasks(matches.value))
const overdue = computed(() => props.items.filter(item => item.due_on && item.due_on < props.today).length)
const days = computed(() => mode.value === 'agenda' ? [] : period(anchor.value, mode.value))
const monthLabel = new Intl.DateTimeFormat('es-CL', { month: 'long', year: 'numeric', timeZone: 'UTC' })
const dayLabel = new Intl.DateTimeFormat('es-CL', { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' })
const periodLabel = computed(() => mode.value === 'month'
    ? monthLabel.format(civilDate(anchor.value))
    : calendarDate(days.value[0]) + ' – ' + calendarDate(days.value.at(-1) ?? null))

function shift(step: number) {
    if (mode.value !== 'agenda') anchor.value = shiftPeriod(anchor.value, mode.value, step)
}
</script>

<template>
    <PageTitle title="Mi trabajo" description="Los pendientes siguen aquí hasta que se resuelvan, aunque hayas leído el aviso.">
        <Link href="/bandeja" class="inline-flex items-center gap-2 font-semibold text-brand hover:underline">
            <Inbox :size="17" aria-hidden="true"/> Ver bandeja
        </Link>
    </PageTitle>

    <section aria-label="Pendientes personales" class="ds-panel grid min-w-0 gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">
                {{ items.length }} {{ items.length === 1 ? 'pendiente' : 'pendientes' }}
                <span v-if="overdue" class="text-sm font-semibold text-danger"> · {{ overdue }} fuera de plazo</span>
            </h2>
            <div class="flex flex-wrap gap-1" role="group" aria-label="Vista de pendientes">
                <TButton v-for="(label, key) in modes" :key="key" size="sm" :aria-pressed="mode === key"
                    :variant="mode === key ? 'primary' : 'ghost'" @click="mode = key">{{ label }}</TButton>
            </div>
        </div>

        <div v-if="items.length" class="flex min-w-0 flex-wrap items-end gap-3">
            <label class="grid min-w-0 grow basis-60 gap-1 font-medium">
                Buscar pendiente
                <input v-model="query" type="search" class="ds-input w-full min-w-0 font-normal" placeholder="Escribe parte del título" />
            </label>
            <label class="grid min-w-0 basis-full gap-1 font-medium sm:basis-60">
                Tipo de pendiente
                <select v-model="kind" class="ds-input w-full min-w-0 font-normal">
                    <option value="">Todos los tipos</option>
                    <option v-for="[value, label] in options" :key="value" :value="value">{{ label }}</option>
                </select>
            </label>
            <TButton v-if="filtered" variant="ghost" @click="query = ''; kind = ''">Limpiar filtros</TButton>
        </div>
        <p v-if="filtered" role="status" class="text-muted">
            {{ matches.length ? 'Mostrando ' + matches.length + ' de ' + items.length : 'Sin pendientes que coincidan' }}
        </p>

        <template v-if="mode === 'agenda'">
            <div v-if="!items.length" class="grid justify-items-center gap-2 py-8 text-center">
                <CheckCircle2 class="text-brand" aria-hidden="true"/>
                <p class="font-semibold">No tienes trabajo pendiente</p>
                <p class="ds-description">Aquí aparecerán tus acciones, entregas, lecturas, capacitaciones y aprobaciones.</p>
            </div>
            <ul v-else-if="matches.length" class="divide-y divide-line">
                <li v-for="item in matches" :key="item.kind + item.url">
                    <Link :href="item.url" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 rounded-lg px-2 py-3 hover:bg-soft sm:grid-cols-[minmax(0,1fr)_auto_auto]">
                        <span class="grid min-w-0 gap-1 wrap-anywhere">
                            <span class="text-xs font-medium text-muted">{{ kinds[item.kind] }}</span>
                            <span class="font-semibold text-brand">{{ item.title }}</span>
                        </span>
                        <span v-if="!item.due_on" class="text-muted">Sin plazo</span>
                        <time v-else :datetime="item.due_on" :class="item.due_on < today ? 'text-danger' : 'text-muted'">
                            {{ item.due_on < today ? 'Vencido · ' : item.due_on === today ? 'Hoy · ' : '' }}{{ calendarDate(item.due_on) }}
                        </time>
                        <ArrowUpRight class="col-start-2 row-span-2 row-start-1 text-brand sm:col-start-3 sm:row-span-1" :size="16" aria-hidden="true"/>
                    </Link>
                </li>
            </ul>
        </template>

        <template v-else>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="flex items-center gap-2 font-semibold" aria-live="polite">
                    <CalendarDays :size="18" class="text-brand" aria-hidden="true"/> {{ periodLabel }}
                </h3>
                <div class="flex items-center gap-1">
                    <TButton variant="ghost" :aria-label="modes[mode] + ' anterior'" @click="shift(-1)">
                        <template #icon><ChevronLeft/></template>
                    </TButton>
                    <TButton variant="secondary" size="sm" @click="anchor = today">Hoy</TButton>
                    <TButton variant="ghost" :aria-label="modes[mode] + ' siguiente'" @click="shift(1)">
                        <template #icon><ChevronRight/></template>
                    </TButton>
                </div>
            </div>
            <ol class="grid min-w-0 gap-2 lg:grid-cols-7">
                <li v-for="(day, index) in days" :key="day"
                    class="min-w-0 rounded-lg border border-line p-2 lg:min-h-24 lg:[grid-column-start:var(--column)]"
                    :class="{ 'border-brand bg-soft': day === today }"
                    :style="{ '--column': index === 0 ? weekOffset(day) + 1 : 'auto' }">
                    <time :datetime="day" :aria-current="day === today ? 'date' : undefined" class="text-xs font-semibold text-muted">
                        {{ dayLabel.format(civilDate(day)) }}<span v-if="day === today" class="text-brand"> · Hoy</span>
                    </time>
                    <Link v-for="item in groups.get(day)" :key="item.kind + item.url" :href="item.url"
                        class="mt-1 block rounded-md bg-soft p-1.5 text-xs wrap-anywhere hover:underline">
                        <span class="block text-muted">{{ kinds[item.kind] }}</span>
                        <span class="font-semibold text-brand">{{ item.title }}</span>
                    </Link>
                </li>
            </ol>
            <p v-if="groups.has(null)" class="ds-description">
                Hay pendientes sin plazo.
                <button type="button" class="font-semibold text-brand hover:underline" @click="mode = 'agenda'">Ver en la agenda</button>
            </p>
        </template>
    </section>
</template>
