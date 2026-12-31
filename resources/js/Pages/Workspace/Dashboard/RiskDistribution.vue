<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { ArrowUpRight } from 'lucide-vue-next'
import { formatRisk, riskBaseBand, riskBaseBands } from '../../../Design/guidedRisk'
import TRiskBandLegend from '../../../Design/TRiskBandLegend.vue'
import { methods } from '../../Risk/models'
import { distribution, riskGroups, type DashboardRisk } from './overview'

type Phase = 'inherent' | 'residual'
const page = usePage<{ auth: { nav: string[] } }>()
const props = defineProps<{ risks: DashboardRisk[]; phase?: Phase; cycle?: number; company?: string | number; filtered?: boolean }>()
const canViewRisks = computed(() => page.props.auth.nav.includes('/riesgos'))
const title = useId()
const chosen = ref<Phase>()
const phase = computed(() => props.phase ?? chosen.value ??
    (props.risks.some(r => r.inherent) && props.risks.every(r => r.score === null) ? 'inherent' : 'residual'))
const totals = computed(() => distribution(props.risks, phase.value))
const groups = computed(() => riskGroups(totals.value.points))
const selected = ref('')
const position = ref('')
const group = computed(() => groups.value.find(g => g.key === selected.value) ?? groups.value[0])
const matrixUrl = computed(() => {
    const params = new URLSearchParams()
    if (group.value) params.set('escala', group.value.key)
    if (props.company) params.set('company', String(props.company))
    if (props.filtered) params.set('desde', 'panel')
    return '/riesgos' + (params.size ? '?' + params : '')
})
const printCells = computed(() => !!props.cycle && (groups.value.length > 1 || (group.value?.scale ?? 0) > 6))
const evaluated = computed(() => groups.value.reduce((sum, g) => sum + g.count, 0))
const byAsset = computed(() => group.value?.method === 'asset')
const bands = computed(() => group.value ? riskBaseBands(group.value.method, group.value.scale) : [])
const rows = computed(() => {
    const current = group.value
    if (!current) return []
    return current.rows.map(y => ({
        y,
        cells: current.columns.map(x => {
            const id = y + '-' + x
            const risks = current.cells.get(id) ?? []
            const band = riskBaseBand(current.method, current.scale, y, x)
            const coordinates = byAsset.value ? 'Amenaza ' + y + ', vulnerabilidad ' + x : 'Probabilidad ' + y + ', impacto ' + x
            const visibleCount = (band ? band.mark + ' ' : '') + risks.length
            const label = coordinates + ' · ' + visibleCount + (risks.length === 1 ? ' riesgo' : ' riesgos') + (band ? ' · ' + band.label + ' · Base ' + y * x : '')
            return { id, count: risks.length, label, band }
        }),
    }))
})
watch([group, () => props.risks], () => { position.value = '' })
</script>

<template>
    <section class="ds-panel min-w-0" :class="{ 'print:break-inside-avoid': !printCells }" :aria-labelledby="title">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 :id="title" class="ds-title">{{ props.phase ? phase === 'inherent' ? 'Riesgo inherente' : 'Riesgo residual' : 'Matriz de riesgos' }}</h2>
            <Link v-if="!cycle && canViewRisks" :href="matrixUrl" class="inline-flex items-center gap-1 text-sm font-semibold text-brand hover:underline">
                Ver matriz <ArrowUpRight :size="16" aria-hidden="true"/>
            </Link>
        </div>
        <div v-if="!props.phase" class="mt-3 inline-flex rounded-lg bg-soft p-1" role="group" aria-label="Evaluación de riesgos">
            <button v-for="mode in (['inherent','residual'] as const)" :key="mode" type="button" :aria-pressed="phase === mode" @click="chosen = mode"
                class="rounded-md px-3 py-1.5 text-sm font-semibold text-muted aria-pressed:bg-white aria-pressed:text-brand aria-pressed:shadow-sm">
                {{ mode === 'inherent' ? 'Inherente' : 'Residual actual' }}
            </button>
        </div>
        <p class="ds-description" aria-live="polite">
            {{ evaluated }} {{ evaluated === 1 ? 'evaluado' : 'evaluados' }} · {{ totals.missing }} sin evaluar
            <template v-if="totals.withoutResidual"> · {{ totals.withoutResidual }} sin residual</template>
            <template v-if="totals.withoutInherent"> · {{ totals.withoutInherent }} sin inherente</template>
            <template v-if="totals.pending"> · {{ totals.pending }} con verificación pendiente</template>
        </p>
        <template v-if="group">
            <table v-if="printCells" class="mt-2 hidden w-full text-left text-xs tabular-nums print:table">
                <caption class="mb-1 text-left">Celdas con escenarios</caption>
                <thead><tr><th>Escala</th><th>Probabilidad</th><th>Impacto</th><th>Total</th></tr></thead>
                <tbody v-for="g in groups" :key="g.key">
                    <tr v-for="[key, risksInCell] in g.cells" :key="key">
                        <td>{{ g.scale }} × {{ g.scale }}</td><td>{{ risksInCell[0].likelihood }}</td>
                        <td>{{ risksInCell[0].impact }}</td><td>{{ risksInCell.length }}</td>
                    </tr>
                </tbody>
            </table>
            <select v-if="groups.length > 1" class="ds-input mt-3 max-w-full print:hidden" aria-label="Método y escala" :value="group.key"
                @change="selected = ($event.target as HTMLSelectElement).value">
                <option v-for="g in groups" :key="g.key" :value="g.key">{{ methods[g.method] }} · {{ g.scale }} × {{ g.scale }} ({{ g.count }})</option>
            </select>
            <div class="mx-auto my-4 grid max-w-md grid-cols-[auto_minmax(0,1fr)] items-center gap-2" :class="{ 'print:hidden': printCells }">
                <span class="ds-label rotate-180 [writing-mode:vertical-rl]">{{ byAsset ? 'Amenaza' : 'Probabilidad' }}</span>
                <div class="max-h-64 overflow-auto p-1">
                    <div class="grid items-center gap-1.5 text-center tabular-nums"
                        :style="{ gridTemplateColumns: '1.75rem repeat(' + group.columns.length + ', minmax(2.1rem, 1fr))' }">
                        <template v-for="row in rows" :key="row.y">
                            <span class="ds-label sticky left-0 bg-white">{{ row.y }}</span>
                            <button v-for="cell in row.cells" :key="cell.id" type="button"
                                :aria-label="cell.label" :title="cell.label" :aria-pressed="cell.id === position"
                                :disabled="!cell.count" :class="cell.band?.style ?? 'bg-soft text-ink'"
                                class="flex h-11 flex-col items-center justify-center rounded-lg text-base font-bold enabled:cursor-pointer enabled:hover:inset-ring-2 enabled:hover:inset-ring-ink/50 aria-pressed:inset-ring-2 aria-pressed:inset-ring-ink disabled:font-normal disabled:text-sm"
                                @click="position = cell.id === position ? '' : cell.id">
                                <span v-if="cell.band" :data-band="cell.band.mark" aria-hidden="true" class="text-xs leading-none font-bold">{{ cell.band.mark }}</span>
                                {{ cell.count }}
                            </button>
                        </template>
                        <span></span><span v-for="x in group.columns" :key="x" class="ds-label sticky bottom-0 bg-white">{{ x }}</span>
                    </div>
                </div>
                <span class="ds-label col-start-2 pl-7 text-center">{{ byAsset ? 'Vulnerabilidad' : 'Impacto' }}</span>
            </div>
            <TRiskBandLegend :bands class="justify-center" :class="{ 'print:hidden': printCells }" />
            <p class="mt-3 text-xs leading-5 text-muted">
                <template v-if="group.method === 'process' && phase === 'residual'">Ejes del inherente. </template>
                <template v-if="bands.length">La letra y el color indican la banda del producto de los ejes. </template>
                <template v-else-if="group.scale > 10">Ejes resumidos con las coordenadas evaluadas. </template>
                <span class="print:hidden">Selecciona un contador para ver sus escenarios.</span>
            </p>
            <div aria-live="polite">
                <component :is="canViewRisks ? Link : 'div'" v-for="risk in group.cells.get(position)" :key="risk.id"
                    :href="canViewRisks ? '/riesgos?id=' + risk.id + (cycle ? '&ciclo=' + cycle : '') : undefined"
                    :class="{ 'text-brand hover:underline': canViewRisks }"
                    class="mt-2 flex items-center justify-between gap-3 border-t border-line pt-2 font-medium">
                    <span class="wrap-anywhere">{{ risk.name }}</span>
                    <span class="shrink-0 tabular-nums">{{ formatRisk(risk.score!) }} / {{ risk.maximum }}<span v-if="canViewRisks"> ↗</span></span>
                </component>
            </div>
        </template>
        <p v-else class="mt-5 rounded-lg bg-soft p-4 text-muted">{{ risks.length ? 'Sin evaluaciones de riesgo ' + (phase === 'inherent' ? 'inherente' : 'residual') + ' en este alcance.' : 'No hay riesgos en este alcance.' }}</p>
    </section>
</template>
