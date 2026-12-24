<script setup lang="ts">
import { computed, ref } from 'vue'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import { analyzeGaps, classifyGap, groupMaturity, maturityTheme } from './maturityGap'
import { matches, type Controls } from '../types'
import WorkDialog from '../Shared/WorkDialog.vue'
import GapRadar from './GapRadar.vue'

const props = defineProps<Pick<Controls, 'maturity' | 'matrix'>>()
defineEmits<{ open: [decisionId: number], openGroup: [controlId: number] }>()
const theme = ref('')
const picking = ref(false)
const search = ref('')
const selected = ref<number[]>([])
const draft = ref<number[]>([])
const applicable = computed(() => props.matrix.flatMap(row => row.cells).filter(cell => cell.applicable))
const themes = computed(() => [...new Set(applicable.value.map(maturityTheme))].sort())
const candidates = computed(() => applicable.value.filter(cell => !theme.value || maturityTheme(cell) === theme.value))
const sample = computed(() => {
    const ids = new Set(selected.value)
    return candidates.value.filter(cell => !ids.size || ids.has(cell.id))
})
const points = computed(() => {
    const decisions = new Map(sample.value.map(cell => [cell.id, cell]))
    return props.maturity.radar.flatMap(point => {
        const cell = decisions.get(point.decision_id)
        return cell ? [{ ...point, cell, theme: maturityTheme(cell), projected: cell.history[0]?.projected_level ?? null }] : []
    })
})
const radarPoints = computed(() => points.value.map(point => ({
    ...point, key: point.cell.control_id, code: point.cell.code, name: point.cell.name,
    framework: point.cell.framework === 'cis' ? 'CIS Controls' : undefined,
})))
const expandedControls = ref<number[]>([])
function toggleControl(id: number) {
    expandedControls.value = expandedControls.value.includes(id) ? expandedControls.value.filter(item => item !== id) : [...expandedControls.value, id]
}
const pending = computed(() => sample.value.filter(cell => cell.current_level === null))
const analysis = computed(() => analyzeGaps(points.value))
const total = computed(() => analysis.value.total)
const format = new Intl.NumberFormat('es-CL', { maximumFractionDigits: 2 })
const number = (value: number | null) => value === null ? '—' : format.format(value)
function range(values: number[]) {
    if (!values.length) return '—'
    const low = Math.min(...values)
    const high = Math.max(...values)
    return low === high ? number(low) : number(low) + ' a ' + number(high)
}
const groups = computed(() => groupMaturity(points.value).map(scopes => {
    const first = scopes[0]
    const projections = scopes.map(point => point.projected).filter(value => value !== null)
    const gaps = scopes.map(point => point.gap)
    return {
        first, scopes, projections: projections.length,
        current: range(scopes.map(point => point.current)), projected: range(projections),
        target: range(scopes.map(point => point.target)), gap: range(gaps),
        classification: gaps.every(gap => gap === first.gap) ? classifyGap(first.gap, analysis.value) : 'Brechas distintas',
    }
}))
function choose() {
    search.value = ''
    draft.value = selected.value.length ? [...selected.value] : candidates.value.map(cell => cell.id)
    picking.value = true
}
const matching = computed(() => candidates.value.filter(cell =>
    matches([cell.code, cell.name, cell.company, cell.service].join(' '), search.value)))
</script>

<template>
    <section class="grid gap-5 border-t border-line pt-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="mr-auto">
                <h3>Análisis GAP</h3>
                <p class="ds-description" role="status">Alcances evaluados · {{total.count}} de {{sample.length}} · {{pending.length}} sin evaluar</p>
            </div>
            <label class="sm:min-w-48"><span class="sr-only">Tema de madurez</span>
                <select v-model="theme" @change="selected=[]">
                    <option value="">Todos los temas</option>
                    <option v-for="name in themes" :key="name">{{name}}</option>
                </select>
            </label>
            <TButton v-if="applicable.length" variant="secondary" @click="choose">Elegir controles</TButton>
            <TButton v-if="selected.length" variant="ghost" @click="selected=[]">Ver todos</TButton>
        </div>
        <template v-if="points.length">
            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                <GapRadar :points="radarPoints" view="maturity" />
                <div class="grid gap-3">
                    <div class="flex flex-wrap gap-x-6 gap-y-1">
                        <div v-for="item in [{label:'Mayor brecha', value:analysis.maximum}, {label:'Menor brecha',value:analysis.minimum}]" :key="item.label">
                            <span class="ds-label">{{item.label}}</span>
                            <p><strong class="mr-1 text-xl tabular-nums">{{item.value?.gap}}</strong> · {{item.value?.count}} {{item.value?.count===1?'control':'controles'}}</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-line">
                        <table class="w-full text-right text-xs tabular-nums [&_td]:p-2 [&_th]:p-2">
                            <caption class="sr-only">Promedios de madurez por tema</caption>
                            <thead class="bg-soft text-muted"><tr><th class="text-left">Tema</th><th>Evaluados</th><th>Actual</th><th>Proyectado</th><th>Objetivo</th><th>Brecha</th></tr></thead>
                            <tbody>
                                <tr v-for="group in analysis.themes" :key="group.theme" class="border-t border-line">
                                    <th scope="row" class="text-left font-medium">{{group.theme}}</th><td>{{group.count}}</td>
                                    <td>{{number(group.current)}}</td><td>{{number(group.projected)}}</td><td>{{number(group.target)}}</td><td>{{number(group.gap)}}</td>
                                </tr>
                            </tbody>
                            <tfoot class="border-t border-line bg-soft font-semibold">
                                <tr><th scope="row" class="text-left">Total</th><td>{{total.count}}</td>
                                    <td>{{number(total.current)}}</td><td>{{number(total.projected)}}</td><td>{{number(total.target)}}</td><td>{{number(total.gap)}}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="text-xs leading-5 text-muted">Promedios por alcance sobre 5. La brecha es el objetivo menos el nivel actual. Los promedios pueden ocultar diferencias entre empresas.
                        <template v-if="total.projections">La proyección se basa en {{total.projections}} de {{total.count}} evaluaciones.</template>
                        <template v-else>Aún no se han registrado proyecciones.</template></p>
                </div>
            </div>
            <div class="matrix-scroll [scrollbar-gutter:stable]" tabindex="0" role="region" aria-label="Niveles de madurez por control">
                <table class="record-table sm:min-w-[60rem] sm:table-fixed">
                    <colgroup class="max-sm:hidden">
                        <col class="w-[29%]"><col class="w-[7%]"><col class="w-[9%]"><col class="w-[7%]">
                        <col class="w-[6%]"><col class="w-[12%]"><col class="w-[30%]">
                    </colgroup>
                    <thead><tr>
                        <th scope="col">Control y alcance</th><th scope="col">Actual</th>
                        <th scope="col">Proyectado</th><th scope="col">Objetivo</th><th scope="col">Brecha</th>
                        <th scope="col">Clasificación</th><th scope="col">Justificación y evidencia</th>
                    </tr></thead>
                    <tbody v-for="group in groups" :key="group.first.cell.control_id" class="max-sm:pb-3">
                        <tr class="bg-soft max-sm:grid-cols-2">
                            <th scope="row" class="static text-left max-sm:col-span-2 max-sm:p-0">
                                <button type="button" class="text-left font-semibold text-brand hover:underline"
                                    :data-group-control="group.first.cell.control_id" aria-haspopup="dialog"
                                    @click="$emit('openGroup', group.first.cell.control_id)">{{ group.first.cell.code }} · {{ group.first.cell.name }}</button>
                                <button type="button" class="mt-1 block text-left text-xs font-semibold text-brand hover:underline"
                                    :aria-expanded="expandedControls.includes(group.first.cell.control_id)" @click="toggleControl(group.first.cell.control_id)">
                                    {{ expandedControls.includes(group.first.cell.control_id) ? 'Ocultar alcances' : 'Ver alcances' }} · {{ group.scopes.length }}
                                </button>
                            </th>
                            <td data-label="Actual" class="font-semibold">{{ group.current }}</td>
                            <td data-label="Proyectado">
                                <strong>{{ group.projected }}</strong>
                                <span v-if="group.projections && group.projections < group.scopes.length" class="block text-xs text-muted">
                                    {{ group.projections }} de {{ group.scopes.length }} alcances
                                </span>
                            </td>
                            <td data-label="Objetivo" class="font-semibold">{{ group.target }}</td>
                            <td data-label="Brecha" class="font-semibold">{{ group.gap }}</td>
                            <td data-label="Clasificación" class="text-xs max-sm:col-span-2">{{ group.classification }}</td>
                            <td class="text-xs max-sm:col-span-2 max-sm:empty:hidden"
                                :data-label="group.scopes.length === 1 && group.first.reason ? 'Justificación y evidencia' : undefined">
                                <template v-if="group.scopes.length === 1">
                                    <p v-if="group.first.reason" class="line-clamp-2">{{ group.first.reason }}</p>
                                    <a v-if="group.first.version_id" :href="'/evidencias/versiones/' + group.first.version_id">Evidencia #{{ group.first.version_id }}</a>
                                </template>
                                <p v-else class="text-muted">Valores de {{ group.scopes.length }} alcances evaluados.</p>
                            </td>
                        </tr>
                        <tr v-for="point in group.scopes" v-show="expandedControls.includes(group.first.cell.control_id)"
                            :key="point.decision_id" class="max-sm:grid-cols-2">
                            <td class="max-sm:col-span-2">
                                <button type="button" class="text-left font-semibold text-brand hover:underline" aria-haspopup="dialog" @click="$emit('open',point.decision_id)">
                                    {{point.cell.code}} · {{point.cell.name}}
                                    <span class="mt-1 block text-xs font-normal text-muted">{{point.cell.company}} · {{point.cell.service}}</span>
                                </button>
                            </td>
                            <td data-label="Actual">{{point.current}}</td>
                            <td data-label="Proyectado">{{point.projected ?? '—'}}</td>
                            <td data-label="Objetivo">{{point.target}}</td>
                            <td data-label="Brecha" class="font-bold">{{point.gap}}</td>
                            <td data-label="Clasificación" class="max-sm:col-span-2"><span class="text-xs font-semibold" :class="point.gap<=0 ? 'text-success' : point.gap===analysis.maximum?.gap ? 'text-warning' : 'text-muted'">{{classifyGap(point.gap,analysis)}}</span></td>
                            <td data-label="Justificación y evidencia" class="max-sm:col-span-2"><p class="line-clamp-2">{{point.reason}}</p><a v-if="point.version_id" :href="'/evidencias/versiones/'+point.version_id">Evidencia #{{point.version_id}}</a></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
        <p v-else class="empty">{{sample.length?'Elige un control pendiente para registrar los niveles de madurez.':'No hay controles aplicables para estos filtros.'}}</p>
        <details v-if="pending.length" :open="!points.length">
            <summary>Controles sin evaluar ({{pending.length}})</summary>
            <ul class="grid gap-2">
                <li v-for="cell in pending" :key="cell.id">
                    <button class="text-left font-medium text-brand hover:underline" aria-haspopup="dialog" @click="$emit('open',cell.id)">
                        {{cell.code}} · {{cell.name}} · {{cell.company}} · {{cell.service}}
                    </button>
                </li>
            </ul>
        </details>
        <WorkDialog v-if="picking" title="Elegir controles" @close="picking=false">
            <div class="grid gap-4">
                <TField label="Buscar control o alcance" v-model="search" type="search" />
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="ds-label" role="status">{{draft.length}} de {{candidates.length}} seleccionados</span>
                    <TButton size="sm" variant="ghost" @click="draft=[]">Quitar selección</TButton>
                </div>
                <div class="grid gap-3">
                    <label v-for="cell in matching" :key="cell.id">
                        <input type="checkbox" v-model="draft" :value="cell.id">
                        <span>{{cell.code}} · {{cell.name}}<span class="block text-xs text-muted">{{cell.company}} · {{cell.service}} · {{cell.period_from}} al {{cell.period_until}}</span></span>
                    </label>
                    <p v-if="!matching.length" class="text-muted">Sin coincidencias</p>
                </div>
                <div class="sticky bottom-0 flex justify-end border-t border-line bg-white py-3">
                    <TButton :disabled="!draft.length" @click="selected=draft;picking=false">Aplicar selección</TButton>
                </div>
            </div>
        </WorkDialog>
    </section>
</template>
