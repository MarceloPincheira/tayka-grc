<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight } from 'lucide-vue-next'
import MaturityRadar from '../../Compliance/Maturity/MaturityRadar.vue'
import { gapSummary, groupGapPoints, type GapControl } from './overview'
import { maturityLink } from '../types'

const props = defineProps<{ controls: GapControl[]; filter: Record<string, string> }>()
const summary = computed(() => gapSummary(props.controls))
const chart = computed(() => summary.value.points.slice(0, 12))
const groups = computed(() => groupGapPoints(chart.value))
const metrics = computed(() => {
    const { current, projected, target, gap } = summary.value.total
    return [{ name: 'Actual', value: current }, { name: 'Proyectado', value: projected }, { name: 'Objetivo', value: target }, { name: 'Brecha', value: gap }]
})
const format = new Intl.NumberFormat('es-CL', { maximumFractionDigits: 2 }).format
</script>
<template>
    <section class="ds-panel min-w-0" aria-labelledby="gap-overview-title">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="gap-overview-title" class="ds-title">Análisis GAP</h2>
            <Link :href="maturityLink(filter)" class="inline-flex items-center gap-1 text-sm font-semibold text-brand hover:underline">
                Ver análisis <ArrowUpRight :size="16" aria-hidden="true" />
            </Link>
        </div>
        <p class="ds-description">Madurez por alcance · {{ summary.points.length }} de {{ summary.applicable }} evaluados · {{ summary.applicable - summary.points.length }} sin evaluar</p>
        <template v-if="chart.length">
            <MaturityRadar v-if="chart.length >= 3" class="mt-2" :points="chart" />
            <div v-else class="my-5 grid gap-3">
                <div v-for="(point, i) in chart" :key="i" class="grid gap-1.5">
                    <strong class="text-sm">{{ point.label }}</strong>
                    <div v-for="(value, label) in { Actual: point.current, Proyectado: point.projected, Objetivo: point.target }" :key="label"
                        class="grid grid-cols-[6rem_1fr_2rem] items-center gap-2 text-xs">
                        {{ label }}<div class="h-2 rounded-full bg-soft"><div v-if="value !== null" class="h-full rounded-full"
                            :class="label === 'Actual' ? 'bg-brand' : label === 'Objetivo' ? 'bg-info' : 'bg-warning'" :style="{ width: value*20 + '%' }" /></div>{{ value ?? '—' }}
                    </div>
                </div>
            </div>
            <dl class="grid grid-cols-2 gap-2 border-t border-line pt-3 sm:grid-cols-4">
                <div v-for="metric in metrics" :key="metric.name">
                    <dt class="ds-label">{{ metric.name }}</dt>
                    <dd class="mt-0.5 text-lg font-bold tabular-nums">{{ metric.value === null ? '—' : format(metric.value) }}</dd>
                </div>
            </dl>
            <p class="mt-1 text-xs text-muted">Promedios por alcance sobre 5 · Con proyección {{ summary.total.projections }} de {{ summary.total.count }}</p>
            <details v-if="chart.length >= 3" class="mt-3">
                <summary class="text-xs font-semibold text-brand">{{ chart.length < summary.points.length ? 'Radar de las 12 mayores brechas · Ver valores' : 'Ver controles del radar' }}</summary>
                <ul class="mt-2 space-y-2 text-xs">
                    <li v-for="group in groups" :key="group.items[0].index" class="border-t border-line pt-2">
                        <details>
                            <summary class="cursor-pointer font-semibold">{{ group.code }} · {{ group.items.length }} {{ group.items.length === 1 ? 'alcance' : 'alcances' }}</summary>
                            <ol class="mt-2 space-y-2">
                                <li v-for="item in group.items" :key="item.index" class="grid gap-1">
                                    <strong>{{ item.index }}. {{ item.point.label }}</strong>
                                    <span>Actual {{ item.point.current }} · Proyectado {{ item.point.projected ?? '—' }} · Objetivo {{ item.point.target }} · Brecha {{ item.point.gap }}</span>
                                </li>
                            </ol>
                        </details>
                    </li>
                </ul>
            </details>
        </template>
        <p v-else class="mt-5 rounded-lg bg-soft p-4 text-muted">{{ summary.applicable ? 'Para comparar los niveles, evalúa un control aplicable.' : 'No hay controles aplicables para este alcance.' }}</p>
    </section>
</template>
