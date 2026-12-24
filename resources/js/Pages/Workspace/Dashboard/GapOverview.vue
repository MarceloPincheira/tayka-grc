<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { ArrowUpRight } from 'lucide-vue-next'
import GapRadar from '../../Compliance/Maturity/GapRadar.vue'
import { gapSummary, type GapControl } from './overview'
import { maturityLink } from '../types'

const page = usePage<{ auth: { nav: string[] } }>()
const props = defineProps<{ controls: GapControl[]; filter: Record<string, string> }>()
const summary = computed(() => gapSummary(props.controls))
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
            <Link v-if="page.props.auth.nav.includes('/controles')" :href="maturityLink(filter)" class="inline-flex items-center gap-1 text-sm font-semibold text-brand hover:underline">
                Ver análisis <ArrowUpRight :size="16" aria-hidden="true" />
            </Link>
        </div>
        <p class="ds-description">Madurez por alcance · {{ summary.points.length }} de {{ summary.applicable }} evaluados · {{ summary.applicable - summary.points.length }} sin evaluar</p>
        <template v-if="summary.points.length">
            <GapRadar class="my-4" :points="summary.points" view="dashboard" />
            <dl class="grid grid-cols-2 gap-2 border-t border-line pt-3 sm:grid-cols-4">
                <div v-for="metric in metrics" :key="metric.name">
                    <dt class="ds-label">{{ metric.name }}</dt>
                    <dd class="mt-0.5 text-lg font-bold tabular-nums">{{ metric.value === null ? '—' : format(metric.value) }}</dd>
                </div>
            </dl>
            <p class="mt-1 text-xs text-muted">Promedios por alcance sobre 5 · Con proyección {{ summary.total.projections }} de {{ summary.total.count }}</p>
        </template>
        <p v-else class="mt-5 rounded-lg bg-soft p-4 text-muted">{{ summary.applicable ? 'Para comparar los niveles, evalúa un control aplicable.' : 'No hay controles aplicables para este alcance.' }}</p>
    </section>
</template>
