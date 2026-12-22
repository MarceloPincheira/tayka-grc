<script setup lang="ts">
import { computed, reactive } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { BookOpen, CalendarDays, ChevronRight, GraduationCap, ListFilter, Search, SearchX } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TProgress from '../../../Design/TProgress.vue'
import TStatus from '../../../Design/TStatus.vue'
import Totals from '../shared/Counts.vue'
import { shortDate } from '../shared/types'
import ProgressSummary from './ProgressSummary.vue'
import { campaignUrl, completion, courseState, type Program } from './program'

const props = defineProps<{ book: Program; mine: boolean }>()
const applied = computed(() => ({ ...props.book.filters, year: props.book.year }))
const form = reactive({ ...applied.value })
const filtered = computed(() => applied.value.q || applied.value.company || applied.value.year)
const resetUrl = computed(() => campaignUrl({ q: '', company: null, scope: applied.value.scope }))
const rows = computed(() => props.book.records.map(row => ({
    ...row,
    status: courseState(row, props.book.today, props.mine ? props.book.personal[row.id] : undefined),
    counts: props.mine ? undefined : props.book.byCampaign?.[row.id],
    url: campaignUrl(applied.value, props.book.page, row.id),
})))
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <nav v-if="book.hasPlan && (book.hasPersonal || mine)" aria-label="Vistas de capacitación"
            class="flex gap-4 border-b border-line text-sm font-semibold sm:gap-7">
            <Link v-for="tab in [
                { label: 'Plan de capacitación', icon: CalendarDays, personal: false, href: '/capacitacion' },
                { label: 'Mis capacitaciones', icon: BookOpen, personal: true, href: '/capacitacion?scope=mine' },
            ]" :key="tab.href" :href="tab.href" :aria-current="tab.personal === mine ? 'page' : undefined"
                :class="tab.personal === mine ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'"
                class="inline-flex items-center gap-2 border-b-2 pt-1 pb-3">
                <component :is="tab.icon" :size="17" class="hidden shrink-0 sm:block" aria-hidden="true" />{{ tab.label }}
            </Link>
        </nav>

        <ProgressSummary v-if="!mine && book.totals?.invited" :counts="book.totals"
            :title="filtered ? 'Avance de la selección' : 'Avance del plan'">
            <details v-if="book.byCompany && book.byCompany.length > 1" class="mt-4 border-t border-line pt-3 text-sm">
                <summary class="cursor-pointer py-1 font-semibold text-brand">Ver por empresa</summary>
                <div v-for="company in book.byCompany" :key="company.id" class="mt-4 grid gap-2">
                    <h3 class="font-semibold">{{ company.name }}</h3>
                    <Totals :counts="company" />
                </div>
            </details>
        </ProgressSummary>

        <section class="ds-panel">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="ds-title">{{ mine ? 'Mis capacitaciones' : 'Campañas' }}</h2>
                <Link v-if="filtered" :href="resetUrl" class="py-1 text-sm font-semibold text-brand hover:underline">Limpiar filtros</Link>
            </div>
            <form role="search" aria-label="Filtros de capacitación" class="mt-4 flex flex-wrap items-end gap-3"
                @submit.prevent="router.get(campaignUrl(form))">
                <div class="min-w-0 basis-full md:flex-1 md:basis-56">
                    <TField v-model="form.q" name="q" type="search" label="Buscar capacitación" maxlength="150"
                        placeholder="Nombre del curso o empresa">
                        <template #icon><Search /></template>
                    </TField>
                </div>
                <label v-if="book.filterCompanies.length || form.company" class="grid min-w-0 flex-1 basis-36 gap-1.5 text-sm font-medium md:max-w-64">
                    Empresa
                    <select v-model="form.company" class="ds-input min-w-0 font-normal" name="company">
                        <option :value="null">Todas</option>
                        <option v-for="company in book.filterCompanies" :key="company.id" :value="company.id">{{ company.name }}</option>
                    </select>
                </label>
                <label class="grid min-w-0 flex-1 basis-24 gap-1.5 text-sm font-medium sm:max-w-32">
                    Año de inicio
                    <input v-model.number="form.year" class="ds-input min-w-0 font-normal" name="year" type="number" min="1900" max="9999" placeholder="Todos" />
                </label>
                <TButton variant="secondary" type="submit" class="min-h-11 max-sm:w-full">
                    <template #icon><ListFilter /></template>Filtrar
                </TButton>
            </form>

            <ul v-if="rows.length" class="mt-5 divide-y divide-line border-t border-line">
                <li v-for="row in rows" :key="row.id" class="relative grid items-center gap-3 py-5 pr-6 last:pb-1 sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-6">
                    <div class="grid min-w-0 gap-1">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <Link :href="row.url" class="font-display text-base font-bold text-brand after:absolute after:inset-0 hover:underline">
                                {{ row.name }}
                            </Link>
                            <TStatus :tone="row.status.tone">{{ row.status.label }}</TStatus>
                        </div>
                        <p class="text-sm">{{ row.company }} · {{ row.owner }}</p>
                        <p v-if="row.starts_on && row.due_on" class="flex flex-wrap gap-x-3 text-xs leading-5 text-muted">
                            <span>Inicio {{ shortDate(row.starts_on) }}</span><span>Fecha límite {{ shortDate(row.due_on) }}</span>
                        </p>
                    </div>
                    <div v-if="row.counts" class="grid gap-1 sm:w-48 lg:w-56">
                        <p class="text-sm tabular-nums">{{ row.counts.passed }} de {{ row.counts.invited }} aprobaron</p>
                        <TProgress :value="completion(row.counts.passed, row.counts.invited)" :label="'Aprobación de ' + row.name" />
                        <p v-if="row.counts.overdue" class="text-xs font-medium text-danger">{{ row.counts.overdue }} fuera de plazo</p>
                    </div>
                    <ChevronRight class="absolute right-0 text-muted" aria-hidden="true" :size="18" />
                </li>
            </ul>
            <div v-else class="mt-5 grid justify-items-center gap-2 border-t border-line px-2 py-8 text-center">
                <component :is="filtered ? SearchX : GraduationCap" class="text-brand" :size="30" aria-hidden="true" />
                <h3 class="font-semibold">{{ filtered || book.page > 1 ? 'Sin coincidencias' : mine ? 'Aún no tienes cursos asignados' : 'Aún no hay campañas' }}</h3>
                <p class="max-w-md text-sm text-muted">
                    {{ filtered ? 'Prueba con otro nombre, cambia el año o limpia los filtros.'
                        : mine ? 'Cuando te inscriban en una capacitación, la verás aquí.'
                        : book.companies.length ? 'Usa «Crear campaña» para elegir a los participantes y preparar el material.'
                        : 'Aquí podrás consultar las campañas que se publiquen para tu empresa.' }}
                </p>
            </div>
            <nav v-if="book.page > 1 || book.more" aria-label="Páginas de capacitación" class="mt-4 flex items-center justify-between gap-2 border-t border-line pt-4 text-sm">
                <Link v-if="book.page > 1" :href="campaignUrl(applied, book.page - 1)" class="py-2 font-semibold text-brand">Anterior</Link>
                <span>Página {{ book.page }}</span>
                <Link v-if="book.more" :href="campaignUrl(applied, book.page + 1)" class="py-2 font-semibold text-brand">Siguiente</Link>
            </nav>
        </section>
    </div>
</template>
