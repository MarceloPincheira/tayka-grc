<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import TDistributionMatrix from '../../../Design/TDistributionMatrix.vue'
import TRiskBandLegend from '../../../Design/TRiskBandLegend.vue'
import { formatRisk, riskBaseBand, riskBaseBands } from '../../../Design/guidedRisk'
import WorkDialog from '../../Compliance/Shared/WorkDialog.vue'
import { methods, type Entry } from '../models'
import { averageScore, axisLimit, riskDistribution, riskScales } from '../riskDistribution'

const props = defineProps<{ records: Entry[]; results: Entry[]; detailUrl: (id: number) => string }>()
const options = computed(() => riskScales(props.records))
const selected = defineModel<string>('selected', { default: '' })
const scale = computed(() => options.value.find(item => item.key === selected.value) ?? options.value[0])
const distribution = computed(() => scale.value && riskDistribution(props.results, scale.value))
const phases = [{ key: 'inherent', title: 'Riesgo inherente' }, { key: 'residual', title: 'Riesgo residual actual' }] as const
const bands = computed(() => scale.value ? riskBaseBands(scale.value.method, scale.value.scale) : [])
const axes = computed(() => scale.value?.method === 'asset'
    ? { y: 'Amenaza', x: 'Vulnerabilidad' }
    : { y: 'Probabilidad', x: 'Impacto' })

type Results = ReturnType<typeof riskDistribution<Entry>>
type Cell = NonNullable<ReturnType<Results['inherent']['cells']['get']>>
const detail = ref<{ title: string; items: Cell } | null>(null)

function axisPages(values: number[]) {
    const pages: number[][] = []
    for (let start = 0; start < values.length; start += axisLimit) pages.push(values.slice(start, start + axisLimit))
    return pages
}
const pageLabel = (page: number[]) => page.length === 1 ? page[0] : page[0] + ' a ' + page.at(-1)
const rows = computed(() => axisPages(distribution.value?.rows ?? []))
const columns = computed(() => axisPages(distribution.value?.columns ?? []))
const rowPage = ref(0)
const columnPage = ref(0)
watch(distribution, () => {
    rowPage.value = columnPage.value = 0
    detail.value = null
})

function summarize(phase: Results['inherent']) {
    return new Map([...phase.cells].map(([key, items]) => [key, { items, average: formatRisk(averageScore(items)) }]))
}
const cells = computed(() => distribution.value && {
    inherent: summarize(distribution.value.inherent),
    residual: summarize(distribution.value.residual),
})
function baseBand(row: number, column: number) {
    const current = scale.value!
    return riskBaseBand(current.method, current.scale, row, column)
}

const description = (row: number, column: number) => axes.value.y + ' ' + row + ' · ' + axes.value.x + ' ' + column
const count = (size: number) => size + (size === 1 ? ' riesgo' : ' riesgos')
</script>

<template>
    <section v-if="scale && distribution && cells" aria-label="Distribución de riesgos" class="mb-6 min-w-0 border-t border-line pt-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="ds-title">Distribución de riesgos</h2>
                <p class="ds-description">Cada celda muestra la base, el número de riesgos y el promedio de sus puntajes. <template v-if="bands.length">La letra identifica la banda de la base.</template></p>
                <p v-if="!bands.length" class="mt-1 text-xs text-muted">Escala simple sin bandas de color. Solo la escala simple de 5 × 5 tiene bandas definidas.</p>
            </div>
            <label class="grid gap-1.5 font-semibold">Método y escala
                <select :value="scale.key" class="ds-input min-w-48 font-normal"
                    @change="selected = ($event.target as HTMLSelectElement).value">
                    <option v-for="option in options" :key="option.key" :value="option.key">{{ methods[option.method] }} · {{ option.scale }} × {{ option.scale }}</option>
                </select>
            </label>
        </div>
        <div v-if="scale.scale > axisLimit && rows.length" class="mt-3 flex flex-wrap items-end gap-3">
            <p class="w-full text-sm text-muted">Ejes resumidos. Ambas matrices muestran solo los niveles con evaluaciones en al menos una fase.
                <span v-if="rows.length > 1 || columns.length > 1">Elige un tramo para comparar los mismos niveles en ambas fases.</span>
            </p>
            <label v-if="rows.length > 1" class="grid gap-1 font-medium">Filas de probabilidad
                <select v-model="rowPage" class="ds-input font-normal">
                    <option v-for="(page, index) in rows" :key="index" :value="index">{{ pageLabel(page) }}</option>
                </select>
            </label>
            <label v-if="columns.length > 1" class="grid gap-1 font-medium">Columnas de impacto
                <select v-model="columnPage" class="ds-input font-normal">
                    <option v-for="(page, index) in columns" :key="index" :value="index">{{ pageLabel(page) }}</option>
                </select>
            </label>
        </div>
        <div v-if="rows.length" class="mt-4 grid min-w-0 items-start gap-4 @2xl:grid-cols-2">
            <article v-for="phase in phases" :key="phase.key" :aria-label="phase.title" class="min-w-0 rounded-xl border border-line p-2 @md:p-4">
                <h3 class="text-sm font-semibold">{{ phase.title }}</h3>
                <p class="mb-3 text-xs text-muted">{{ count(distribution[phase.key].count) }} en la escala · {{ scale.scale }} × {{ scale.scale }}</p>
                <TDistributionMatrix :rows="rows[rowPage]" :columns="columns[columnPage]" :title="phase.title" :vertical="axes.y" :horizontal="axes.x">
                    <template #default="{ row, column }">
                        <template v-for="{ cell, band } in [{ cell: cells[phase.key].get(row + '-' + column), band: baseBand(row, column) }]" :key="row + '-' + column">
                            <component :is="cell ? 'button' : 'div'" :type="cell ? 'button' : undefined"
                                :role="cell ? undefined : 'group'"
                                :aria-label="description(row, column) + (cell
                                    ? ' · Base ' + row * column + ' · ' + cell.items.length + ' · Prom. ' + cell.average
                                    : ' · 0 riesgos · Base ' + row * column) + (band ? ' · ' + band.label : '')"
                                :aria-description="cell ? count(cell.items.length) + ' · Puntaje promedio ' + cell.average : undefined"
                                :data-band="band?.mark"
                                :class="[band?.style ?? 'bg-soft text-ink', cell && 'cursor-pointer hover:brightness-95 focus-visible:outline-2 focus-visible:outline-brand',
                                    band ? 'min-h-[5.5rem] @[4.25rem]/cell:min-h-16 before:text-xs before:leading-none before:font-bold before:content-[attr(data-band)]'
                                         : 'min-h-[4.5rem] @[4.25rem]/cell:min-h-12']"
                                class="grid aspect-video w-full min-w-0 place-content-center gap-0.5 rounded-lg"
                                @click="cell && (detail = { title: phase.title + ' · ' + description(row, column), items: cell.items })">
                                <span class="text-[11px] leading-none"><span class="block @[4.25rem]/cell:inline">Base </span>{{ row * column + ' ' }}</span>
                                <strong class="text-lg leading-none">{{ (cell?.items.length ?? 0) + ' ' }}</strong>
                                <span class="text-[11px] leading-none"><span v-if="cell" class="block @[4.25rem]/cell:inline">Prom. </span>{{ cell?.average ?? '—' }}</span>
                            </component>
                        </template>
                    </template>
                </TDistributionMatrix>
            </article>
        </div>
        <p v-else role="status" class="mt-4 rounded-lg bg-soft p-4 text-muted">Sin evaluaciones en esta escala.</p>
        <div v-if="bands.length" class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="text-xs text-muted">Color según la base de cada celda</p>
            <TRiskBandLegend :bands />
        </div>
        <WorkDialog v-if="detail" :title="detail.title" @close="detail = null">
            <ul class="divide-y divide-line">
                <li v-for="{ record, point } in detail.items" :key="record.id" class="flex items-start justify-between gap-3 py-2">
                    <div>
                        <Link :href="detailUrl(record.id)" preserve-state class="font-semibold text-brand hover:underline">{{ record.name }}</Link>
                        <p class="text-xs text-muted">#{{ record.id }} · {{ record.company }}</p>
                    </div>
                    <strong class="shrink-0 tabular-nums">{{ formatRisk(point.score) }}</strong>
                </li>
            </ul>
        </WorkDialog>
    </section>
</template>
