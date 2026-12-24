<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import TDistributionMatrix from '../../../Design/TDistributionMatrix.vue'
import { formatRisk, riskBaseBand, riskBaseBands } from '../../../Design/guidedRisk'
import WorkDialog from '../../Compliance/Shared/WorkDialog.vue'
import { methods, type Entry } from '../models'
import { averageScore, riskDistribution, riskScales } from '../riskDistribution'

const props = defineProps<{ records: Entry[]; results: Entry[]; detailUrl: (id: number) => string }>()
const options = computed(() => riskScales(props.records))
const selected = ref('')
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
                <p class="ds-description">Cada celda muestra la base, el número de riesgos y el promedio de sus puntajes registrados.</p>
            </div>
            <label class="grid gap-1.5 font-semibold">Método y escala
                <select :value="scale.key" class="ds-input min-w-48 font-normal"
                    @change="selected = ($event.target as HTMLSelectElement).value; detail = null">
                    <option v-for="option in options" :key="option.key" :value="option.key">{{ methods[option.method] }} · {{ option.scale }} × {{ option.scale }}</option>
                </select>
            </label>
        </div>
        <div class="mt-4 grid min-w-0 items-start gap-4 @2xl:grid-cols-2">
            <article v-for="phase in phases" :key="phase.key" :aria-label="phase.title" class="min-w-0 rounded-xl border border-line p-3 @md:p-4">
                <h3 class="text-sm font-semibold">{{ phase.title }}</h3>
                <p class="mb-3 text-xs text-muted">{{ count(distribution[phase.key].count) }} en la escala · {{ scale.scale }} × {{ scale.scale }}</p>
                <TDistributionMatrix :levels="distribution.levels" :title="phase.title" :vertical="axes.y" :horizontal="axes.x">
                    <template #default="{ row, column }">
                        <template v-for="{ cell, band } in [{ cell: cells[phase.key].get(row + '-' + column), band: baseBand(row, column) }]" :key="row + '-' + column">
                            <component :is="cell ? 'button' : 'div'" :type="cell ? 'button' : undefined"
                                :role="cell ? undefined : 'group'"
                                :aria-label="description(row, column) + (cell
                                    ? ' · Base ' + row * column + ' · ' + cell.items.length + ' · Prom. ' + cell.average
                                    : ' · 0 riesgos · Base ' + row * column) + (band ? ' · ' + band.label : '')"
                                :aria-description="cell ? count(cell.items.length) + ' · Puntaje promedio ' + cell.average : undefined"
                                :class="[band?.style ?? 'bg-soft text-ink', cell && 'cursor-pointer hover:brightness-95 focus-visible:outline-2 focus-visible:outline-brand']"
                                class="grid aspect-video w-full min-w-0 place-content-center gap-0.5 rounded-lg px-1"
                                @click="cell && (detail = { title: phase.title + ' · ' + description(row, column), items: cell.items })">
                                <span class="text-[10px] leading-none">{{ 'Base ' + row * column + ' ' }}</span>
                                <strong class="text-lg leading-none">{{ (cell?.items.length ?? 0) + ' ' }}</strong>
                                <span class="text-[11px] leading-none">{{ cell ? 'Prom. ' + cell.average : '—' }}</span>
                            </component>
                        </template>
                    </template>
                </TDistributionMatrix>
            </article>
        </div>
        <div v-if="bands.length" class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="text-xs text-muted">Color según la base de cada celda</p>
            <ul class="flex flex-wrap gap-x-3 gap-y-2 text-xs">
                <li v-for="band in bands" :key="band.label" class="flex items-center gap-1.5">
                    <span class="size-3.5 rounded-sm" :class="band.style" aria-hidden="true" />
                    {{ band.label }} <span class="text-muted">{{ band.range }}</span>
                </li>
            </ul>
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
