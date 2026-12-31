<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, ArrowUpRight, CalendarPlus, Printer, Search } from 'lucide-vue-next'
import TField from '../../Design/TField.vue'
import TProgress from '../../Design/TProgress.vue'
import TStatus from '../../Design/TStatus.vue'
import { formatRisk } from '../../Design/guidedRisk'
import RiskDistribution from '../Workspace/Dashboard/RiskDistribution.vue'
import type { DashboardRisk, MatrixPoint } from '../Workspace/Dashboard/overview'
import TaskForm from './Actions/TaskForm.vue'
import { date, methods, normalizeSearch } from './models'

const strategies = { reduce: 'Reducir', avoid: 'Evitar', transfer: 'Transferir', accept: 'Aceptar' }
type Rating = MatrixPoint & { id: number; score: number; date: string }
type Scenario = {
    id: number; name: string; owner: string; inherent: Rating | null; residual: Rating | null
    above: boolean; pending: boolean; ready: boolean; reviewed: boolean
    strategy: keyof typeof strategies | null; justification: string | null; reviewed_by: number | null; reviewed_at: string | null
}
const props = defineProps<{
    cycle: { id: number; name: string; method: keyof typeof methods; company: string; starts_on: string; ends_on: string
        review_on: string; threshold: number; criteria: string; closed_at: string | null; closed_by: number | null }
    rows: Scenario[]
    manage: boolean
    treat: boolean
    accept: boolean
    print: boolean
}>()
const path = computed(() => '/riesgos/ciclos/' + props.cycle.id)
const availableStrategies = computed(() => {
    const { accept, ...alternatives } = strategies
    return props.accept ? strategies : alternatives
})
const editing = computed(() => props.manage && !props.cycle.closed_at && !props.print)
const reviewed = computed(() => props.rows.filter(row => row.reviewed).length)
const alerts = computed(() => props.rows.filter(row => row.above).length)
const risks = computed<DashboardRisk[]>(() => props.rows.map(row => ({
    id: row.id, name: row.name, method: props.cycle.method, inherent: row.inherent,
    score: row.residual?.score ?? null, scale: row.residual?.scale ?? null, maximum: row.residual?.maximum ?? null,
    date: row.residual?.date ?? null, likelihood: row.residual?.likelihood ?? null, impact: row.residual?.impact ?? null,
    pending: row.pending, critical: row.above,
})))
const state = ref('all')
const search = ref('')
const visible = computed(() => props.rows.filter(row => {
    if (state.value === 'pending' && row.reviewed) return false
    if (state.value === 'above' && !row.above) return false
    if (state.value === 'reviewed' && !row.reviewed) return false
    return normalizeSearch('#' + row.id + ' ' + row.name + ' ' + row.owner).includes(normalizeSearch(search.value))
}))
function status(row: Scenario) {
    if (row.reviewed) return 'Revisado'
    if (row.pending) return 'Verificación pendiente'
    if (!row.inherent) return row.residual ? 'Sin inherente' : 'Sin evaluar'
    if (!row.residual) return 'Sin residual'
    if (!row.ready) return 'Actualizar residual'
    return row.strategy ? 'Revisión desactualizada' : 'Tratamiento pendiente'
}
function scenarioUrl(id: number) {
    return '/riesgos?id=' + id + '&ciclo=' + props.cycle.id
}
onMounted(async () => {
    if (props.print) {
        await document.fonts.ready
        window.print()
    }
})
</script>

<template>
    <Head :title="cycle.name + ' · Ciclo de evaluación'" />
    <div id="risk-cycle" class="grid min-w-0 gap-5 [overflow-wrap:anywhere]">
        <nav class="flex flex-wrap items-center justify-between gap-3 print:hidden" aria-label="Acciones del ciclo">
            <Link href="/riesgos/ciclos" class="inline-flex items-center gap-2 font-medium text-brand hover:underline">
                <ArrowLeft :size="16" aria-hidden="true" /> Ciclos de evaluación
            </Link>
            <div class="flex flex-wrap gap-4 text-sm font-semibold text-brand">
                <Link v-if="manage" :href="'/riesgos/ciclos?repetir=' + cycle.id" class="inline-flex min-h-10 items-center gap-2 hover:underline">
                    <CalendarPlus :size="16" aria-hidden="true" /> Preparar siguiente ciclo
                </Link>
                <a :href="path + '?imprimir=1'" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-2 hover:underline">
                    <Printer :size="16" aria-hidden="true" /> Imprimir o guardar PDF
                </a>
            </div>
        </nav>
        <header>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-[32px] leading-10 font-extrabold">{{ cycle.name }}</h1>
                <TStatus :tone="cycle.closed_at ? 'success' : 'info'">{{ cycle.closed_at ? 'Cerrado' : 'Abierto' }}</TStatus>
            </div>
            <p class="ds-description">{{ cycle.company }} · {{ methods[cycle.method] }} · {{ date(cycle.starts_on) }} al {{ date(cycle.ends_on) }}</p>
            <p v-if="cycle.closed_at" class="mt-1 text-sm text-muted">Cierre del {{ date(cycle.closed_at) }} por la cuenta #{{ cycle.closed_by }} · Informe histórico</p>
        </header>
        <section class="ds-panel grid min-w-0 gap-5 lg:grid-cols-2" aria-label="Avance del ciclo">
            <div>
                <h2 class="ds-title">{{ reviewed }} de {{ rows.length }} escenarios revisados</h2>
                <TProgress class="mt-2" label="Escenarios revisados" :value="rows.length ? Math.floor(reviewed * 100 / rows.length) : 0" />
                <p class="ds-description">{{ rows.length - reviewed }} pendientes · {{ alerts }} sobre el umbral · Próxima revisión el {{ date(cycle.review_on) }}</p>
            </div>
            <div>
                <h2 class="font-semibold">Apetito de riesgo · {{ cycle.threshold }} % del máximo de cada escala</h2>
                <p class="ds-description whitespace-pre-line">{{ cycle.criteria }}</p>
            </div>
        </section>
        <div class="grid min-w-0 gap-5 xl:grid-cols-2 print:grid-cols-2 print:gap-2">
            <RiskDistribution :risks="risks" :cycle="cycle.id" phase="inherent" />
            <RiskDistribution :risks="risks" :cycle="cycle.id" phase="residual" />
        </div>

        <section class="ds-panel min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="ds-title">Tratamiento por escenario</h2>
                <div v-if="!print" class="flex flex-wrap items-end gap-3 print:hidden">
                    <TField v-model="search" type="search" label="Buscar escenario o cargo"><Search /></TField>
                    <label class="grid min-w-0 gap-1.5 font-medium">Estado
                        <select v-model="state" class="ds-input">
                            <option value="all">Todos</option>
                            <option value="pending">Pendientes</option>
                            <option value="above">Sobre el umbral</option>
                            <option value="reviewed">Revisados</option>
                        </select>
                    </label>
                </div>
            </div>
            <p v-if="editing" class="ds-description print:hidden">
                Registra el inherente y el residual del período en la ficha. La estrategia documenta la revisión. Las aceptaciones formales y las acciones se gestionan en la ficha.
            </p>
            <p v-if="!visible.length" class="mt-5 text-muted">No hay escenarios para esta búsqueda.</p>
            <article v-for="row in visible" :id="'escenario-' + row.id" :key="row.id" class="mt-5 scroll-mt-4 border-t border-line pt-5 print:break-inside-avoid">
                <div class="grid min-w-0 items-start gap-4 md:grid-cols-[minmax(12rem,1fr)_minmax(8rem,auto)_minmax(8rem,auto)_11rem]">
                    <div>
                        <h3 class="font-semibold"><Link :href="scenarioUrl(row.id)" class="text-brand hover:underline">{{ row.name }}</Link></h3>
                        <p class="mt-1 text-xs text-muted">#{{ row.id }} · {{ row.owner }}</p>
                    </div>
                    <dl v-for="phase in (['inherent', 'residual'] as const)" :key="phase">
                        <dt class="ds-label">{{ phase === 'inherent' ? 'Inherente' : 'Residual' }}</dt>
                        <dd v-if="row[phase]" class="font-bold tabular-nums">
                            {{ formatRisk(row[phase].score) }} / {{ row[phase].maximum }}
                            <span class="mt-1 block text-xs font-normal text-muted">{{ date(row[phase].date) }}</span>
                        </dd>
                        <dd v-else>—</dd>
                    </dl>
                    <div class="flex flex-wrap gap-1">
                        <TStatus :tone="row.reviewed ? 'success' : 'neutral'">{{ status(row) }}</TStatus>
                        <TStatus v-if="row.above" tone="warning">Sobre el umbral</TStatus>
                    </div>
                </div>
                <div v-if="row.strategy" class="mt-3 rounded-lg bg-soft p-3 text-sm">
                    <p class="font-semibold">{{ row.reviewed ? '' : 'Revisión anterior · ' }}{{ strategies[row.strategy] }} · {{ date(row.reviewed_at) }} · Cuenta #{{ row.reviewed_by }}</p>
                    <p class="mt-1 whitespace-pre-line">{{ row.justification }}</p>
                </div>
                <div v-if="treat && !cycle.closed_at && !print" class="mt-3 flex flex-wrap items-baseline gap-x-5 gap-y-2 print:hidden">
                    <Link :href="scenarioUrl(row.id) + (row.ready ? '' : '#evaluacion')" class="inline-flex items-center gap-1 font-semibold text-brand hover:underline">
                        {{ row.ready ? 'Abrir ficha' : 'Evaluar en la ficha' }}<ArrowUpRight :size="15" aria-hidden="true" />
                    </Link>
                    <details v-if="row.ready" :key="row.reviewed_at ?? 'pending'" name="revision" class="open:w-full">
                        <summary class="cursor-pointer font-semibold text-brand">{{ row.reviewed ? 'Modificar tratamiento' : 'Revisar tratamiento' }}</summary>
                        <TaskForm :action="path + '/revisar/' + row.id" submit="Guardar revisión" class="mt-4">
                            <input type="hidden" name="inherent_id" :value="row.inherent?.id" />
                            <input type="hidden" name="residual_id" :value="row.residual?.id" />
                            <label class="grid content-start gap-1.5 font-medium">Estrategia
                                <select name="strategy" class="ds-input" :value="row.strategy ?? ''" required>
                                    <option value="" disabled>Selecciona una estrategia</option>
                                    <option v-for="(label, key) in availableStrategies" :key="key" :value="key">{{ label }}</option>
                                </select>
                            </label>
                            <label class="grid gap-1.5 font-medium">Justificación
                                <textarea class="ds-input" name="justification" :value="row.justification" required maxlength="5000" />
                            </label>
                        </TaskForm>
                    </details>
                </div>
            </article>
        </section>

        <section v-if="editing" class="ds-panel print:hidden">
            <h2 class="ds-title">Cierre del ciclo</h2>
            <p v-if="reviewed !== rows.length" class="ds-description">Completa las revisiones pendientes antes de cerrar.</p>
            <details v-else class="mt-3">
                <summary class="cursor-pointer font-semibold text-brand">Preparar cierre</summary>
                <p class="ds-description">El informe conservará estos resultados. Después del cierre no podrás modificar este ciclo.</p>
                <TaskForm :action="path + '/cerrar'" submit="Confirmar cierre" compact class="mt-3" />
            </details>
        </section>
    </div>
</template>

<style>
@media print {
    body:has(#risk-cycle) #menu-principal,
    body:has(#risk-cycle) #menu-principal + header { display: none; }
    body:has(#risk-cycle) .min-h-screen:has(#contenido),
    body:has(#risk-cycle) #contenido { padding: 0; }
    body:has(#risk-cycle) { background: white; }
    #risk-cycle {
        display: block;
        color-scheme: light;
        --color-white: white;
        --color-ink: #102f3c;
        --color-soft: #f6f8fa;
        --color-muted: #526775;
        --color-brand: #08796b;
        --color-line: #e1e7ec;
        color: var(--color-ink);
        print-color-adjust: exact;
    }
    #risk-cycle article { display: block; }
    #risk-cycle article > div:first-child { grid-template-columns: 1fr 6rem 6rem 9rem; gap: 0.5rem; }
    #risk-cycle .ds-panel { margin-top: 0.75rem; padding: 0.75rem; box-shadow: none; }
    #risk-cycle .overflow-auto { max-height: none; overflow: visible; }
}
</style>
