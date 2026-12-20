<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight } from 'lucide-vue-next'
import { formatRisk, riskBands } from '../../Design/guidedRisk'
import { levels } from '../../Design/riskMatrix'
import { methods } from '../Risk/models'
import { cellBand, riskGroups, type DashboardRisk } from './overview'

const props = defineProps<{ risks: DashboardRisk[] }>()
const groups = computed(() => riskGroups(props.risks))
const selected = ref('')
const position = ref('')
const group = computed(() => groups.value.find(g => g.key === selected.value) ?? groups.value[0])
const evaluated = computed(() => groups.value.reduce((sum, g) => sum + g.count, 0))
const byAsset = computed(() => group.value?.method === 'asset')
const bands = computed(() => {
    const current = group.value
    if (!current) return []
    return current.method === 'simple' ? current.scale === 5 ? levels : [] : riskBands[current.method]
})
const rows = computed(() => {
    const current = group.value
    if (!current) return []
    return current.rows.map(y => ({
        y,
        cells: current.columns.map(x => {
            const id = y + '-' + x
            const risks = current.cells.get(id) ?? []
            const band = cellBand(current.method, current.scale, y, x, risks)
            const coordinates = byAsset.value ? 'Amenaza ' + y + ', vulnerabilidad ' + x : 'Probabilidad ' + y + ', impacto ' + x
            const label = coordinates + ' · ' + risks.length + (risks.length === 1 ? ' riesgo' : ' riesgos') + (band ? ' · ' + band.label : '')
            return { id, count: risks.length, label, style: band?.style ?? 'bg-soft text-ink' }
        }),
    }))
})
watch([group, () => props.risks], () => { position.value = '' })
</script>

<template>
    <section class="ds-panel" aria-labelledby="risk-distribution-title">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="risk-distribution-title" class="ds-title">Matriz de riesgos</h2>
            <Link href="/riesgos" class="inline-flex items-center gap-1 text-sm font-semibold text-brand hover:underline">
                Ver matriz <ArrowUpRight :size="16" aria-hidden="true"/>
            </Link>
        </div>
        <p class="ds-description">Residual actual · {{ evaluated }} {{ evaluated === 1 ? 'evaluado' : 'evaluados' }} · {{ risks.length - evaluated }} sin evaluar</p>
        <template v-if="group">
            <select v-if="groups.length > 1" class="ds-input mt-3 max-w-full" aria-label="Método y escala" :value="group.key"
                @change="selected = ($event.target as HTMLSelectElement).value">
                <option v-for="g in groups" :key="g.key" :value="g.key">{{ methods[g.method] }} · {{ g.scale }} × {{ g.scale }} ({{ g.count }})</option>
            </select>
            <div class="mx-auto my-4 grid max-w-md grid-cols-[auto_minmax(0,1fr)] items-center gap-2">
                <span class="ds-label rotate-180 [writing-mode:vertical-rl]">{{ byAsset ? 'Amenaza' : 'Probabilidad' }}</span>
                <div class="max-h-64 overflow-auto p-1">
                    <div class="grid items-center gap-1.5 text-center tabular-nums"
                        :style="{ gridTemplateColumns: '1.75rem repeat(' + group.columns.length + ', minmax(2.1rem, 1fr))' }">
                        <template v-for="row in rows" :key="row.y">
                            <span class="ds-label sticky left-0 bg-white">{{ row.y }}</span>
                            <button v-for="cell in row.cells" :key="cell.id" type="button"
                                :aria-label="cell.label" :title="cell.label" :aria-pressed="cell.id === position"
                                :disabled="!cell.count" :class="cell.style"
                                class="h-10 rounded-lg text-base font-bold enabled:cursor-pointer enabled:hover:inset-ring-2 enabled:hover:inset-ring-ink/50 aria-pressed:inset-ring-2 aria-pressed:inset-ring-ink disabled:font-normal disabled:text-sm"
                                @click="position = cell.id === position ? '' : cell.id">{{ cell.count }}</button>
                        </template>
                        <span></span><span v-for="x in group.columns" :key="x" class="ds-label sticky bottom-0 bg-white">{{ x }}</span>
                    </div>
                </div>
                <span class="ds-label col-start-2 pl-7 text-center">{{ byAsset ? 'Vulnerabilidad' : 'Impacto' }}</span>
            </div>
            <ul class="flex flex-wrap justify-center gap-x-4 gap-y-2 text-xs">
                <li v-for="band in bands" :key="band.label" class="flex items-center gap-1.5">
                    <span class="size-3.5 rounded-sm" :class="band.style" aria-hidden="true"/>{{ band.label }}
                </li>
            </ul>
            <p class="mt-3 text-xs leading-5 text-muted">
                <template v-if="group.method === 'process'">Ejes del inherente. </template>
                <template v-if="group.method !== 'simple'">El color indica el mayor residual de la celda. </template>
                <template v-else-if="group.scale === 5">Bandas orientativas. </template>
                <template v-else-if="group.scale > 10">Ejes resumidos con las coordenadas evaluadas. </template>
                Selecciona un contador para ver sus escenarios.
            </p>
            <div aria-live="polite">
                <Link v-for="risk in group.cells.get(position)" :key="risk.id" :href="'/riesgos?id=' + risk.id"
                    class="mt-2 flex items-center justify-between gap-3 border-t border-line pt-2 font-medium text-brand hover:underline">
                    <span class="wrap-anywhere">{{ risk.name }}</span>
                    <span class="shrink-0 tabular-nums">{{ formatRisk(risk.score!) }} / {{ risk.maximum }} ↗</span>
                </Link>
            </div>
        </template>
        <p v-else class="mt-5 rounded-lg bg-soft p-4 text-muted">{{ risks.length ? 'Registra una evaluación residual para ubicar los riesgos en la matriz.' : 'No hay riesgos en este alcance.' }}</p>
    </section>
</template>
