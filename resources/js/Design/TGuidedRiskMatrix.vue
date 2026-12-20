<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Check, Circle, Diamond, Pencil } from 'lucide-vue-next'
import TStatus from './TStatus.vue'
import {
    controlFactor, formatRisk, guidedDifference, guidedRows, matchesReference, riskBand, riskBands,
    type GuidedMethod, type GuidedPoint,
} from './guidedRisk'

const props = defineProps<{
    method: GuidedMethod
    inherent?: GuidedPoint | null
    residual?: GuidedPoint | null
    projected?: GuidedPoint | null
    pending?: boolean
    preview?: GuidedPoint | null
    kind?: 'inherente' | 'residual' | 'simulacion'
}>()

const formatDate = new Intl.DateTimeFormat('es', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' })
const axes = computed(() => props.method === 'asset'
    ? { y: 'Amenaza', x: 'Vulnerabilidad', max: 80, scale: 4 }
    : { y: 'Probabilidad', x: 'Impacto', max: 25, scale: 5 })
const previewNames = { inherente: 'Inherente', residual: 'Residual', simulacion: 'Simulación' }

function calculation(point: GuidedPoint) {
    const { likelihood, impact, factors } = point
    if (!factors) return
    const coordinates = likelihood + ' × ' + impact
    if (props.method === 'asset') {
        const cid = '(' + [factors.confidentiality, factors.integrity, factors.availability].join(' + ') + ') ÷ 3'
        return { caption: 'Valor del activo · ' + cid, formula: cid + ' × ' + coordinates }
    }
    const protection = controlFactor(factors)
    if (!protection) return
    const multiplier = formatRisk(protection.factor)
    const type = factors.control_type === 'specific' ? 'Controles específicos' : 'Controles genéricos'
    const label = protection.grade ? type + ' · Grado ' + protection.grade + ' de 5' : 'Sin protección'
    return { caption: label + ' · Factor ' + multiplier, formula: coordinates + ' × ' + multiplier }
}

const comparisons = computed(() => [
    { key: 'inherent', label: 'Riesgo inherente', point: props.inherent, symbol: Diamond, position: 'top-1 left-1 size-2 fill-current' },
    { key: 'residual', label: 'Residual actual', point: props.residual, symbol: Circle, position: 'top-1 right-1 size-2 fill-current' },
    { key: 'projected', label: 'Residual proyectado', point: props.projected, symbol: Check, position: 'right-1 bottom-0.5 size-3' },
    { key: 'preview', label: 'Vista previa · ' + previewNames[props.kind ?? 'simulacion'], point: props.preview, symbol: Pencil, position: 'bottom-1 left-1 size-2.5' },
].filter(item => item.key !== 'preview' || item.point).map(item => ({
    ...item,
    band: item.point && riskBand(props.method, item.point.score),
    calculation: item.point && calculation(item.point),
    delta: props.residual && item.point && (item.key === 'projected' || (item.key === 'preview' && props.kind === 'simulacion'))
        ? guidedDifference(props.residual, item.point) ?? 'Usa otra evaluación inherente de referencia.'
        : undefined,
})))

const phases = computed(() => comparisons.value.filter(item => item.point))
const selected = ref('')
watch(() => [props.inherent?.id, props.residual?.id, props.projected?.id, props.preview], () => {
    selected.value = props.preview ? 'preview' : 'residual'
}, { immediate: true })
const current = computed(() => phases.value.find(item => item.key === selected.value) ?? phases.value[0])

const rows = computed(() => {
    const reference = current.value?.point
    const { y, x, max } = axes.value
    return guidedRows(props.method, reference).map(row => ({
        likelihood: row.likelihood,
        cells: row.cells.map(cell => {
            const markers = phases.value.filter(item => matchesReference(cell, reference, item.point))
            const band = cell.score !== undefined ? riskBand(props.method, cell.score) : undefined
            const score = cell.score !== undefined ? formatRisk(cell.score) : '—'
            const description = [
                y + ' ' + cell.likelihood + ', ' + x.toLowerCase() + ' ' + cell.impact,
                band ? score + ' de ' + max + ', ' + band.label : 'Sin evaluar',
                ...markers.map(item => item.label),
            ].join('. ')
            return { impact: cell.impact, description, score, style: band?.style, markers }
        }),
    }))
})
</script>

<template>
    <div class="@container min-w-0">
        <div class="grid min-w-0 items-center gap-6 @3xl:grid-cols-[1.2fr_1fr] @3xl:gap-8">
            <fieldset class="mx-auto w-full max-w-lg min-w-0">
                <legend class="sr-only">Matriz de riesgo</legend>
                <div class="mb-3 grid min-w-0 gap-1.5">
                    <label v-if="phases.length > 1" class="flex flex-wrap items-center gap-x-3 gap-y-1.5 font-medium">
                        Fase de la matriz
                        <select :value="current.key" class="ds-input h-10 min-w-0 grow basis-60 font-normal"
                                @change="selected = ($event.target as HTMLSelectElement).value">
                            <option v-for="phase in phases" :key="phase.key" :value="phase.key">{{ phase.label }}</option>
                        </select>
                    </label>
                    <p v-else class="font-semibold">{{ current?.label ?? 'Riesgo inherente' }} · {{ axes.scale }} × {{ axes.scale }}</p>
                    <p class="text-[13px] leading-5 text-muted tabular-nums" role="status">
                        {{ current?.calculation?.caption ?? (method === 'asset'
                            ? 'Completa la evaluación para calcular el valor del activo.'
                            : 'Sin protección · Factor 1') }}
                    </p>
                </div>
                <div class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-2">
                    <span aria-hidden="true" class="ds-label rotate-180 justify-self-center [writing-mode:vertical-rl]">{{ axes.y }}</span>
                    <div class="overflow-x-auto p-1">
                        <div class="grid items-center gap-1.5 text-center tabular-nums"
                             :style="{ gridTemplateColumns: '1.25rem repeat(' + axes.scale + ', minmax(2.125rem, 1fr))' }">
                            <template v-for="row in rows" :key="row.likelihood">
                                <span aria-hidden="true" class="ds-label sticky left-0 z-10 bg-white">{{ row.likelihood }}</span>
                                <div v-for="cell in row.cells" :key="cell.impact" :title="cell.description">
                                    <span class="sr-only">{{ cell.description }}</span>
                                    <span aria-hidden="true" :class="[cell.style ?? 'bg-soft text-muted', cell.markers.length && 'inset-ring-2 inset-ring-ink']"
                                          class="relative grid h-12 place-items-center rounded-lg text-xs font-semibold @xs:text-sm @md:h-14 @md:text-base">
                                        {{ cell.score }}
                                        <component v-for="marker in cell.markers" :key="marker.key" :is="marker.symbol"
                                                   class="absolute" :class="marker.position" :stroke-width="3" />
                                    </span>
                                </div>
                            </template>
                            <span aria-hidden="true"></span>
                            <span v-for="impact in axes.scale" :key="impact" aria-hidden="true" class="ds-label">{{ impact }}</span>
                        </div>
                    </div>
                    <span aria-hidden="true" class="ds-label col-start-2 pl-6 text-center">{{ axes.x }}</span>
                </div>
            </fieldset>

            <dl class="grid min-w-0 gap-4">
                <div v-for="item in comparisons" :key="item.key"
                     :class="item.key === 'projected' || item.key === 'preview' ? 'rounded-xl border border-brand/25 bg-teal-50/60 p-4' : 'first:border-b first:border-line first:pb-4'"
                     :aria-live="item.key === 'preview' ? 'polite' : undefined" :aria-atomic="item.key === 'preview' || undefined">
                    <dt class="flex items-center gap-2 font-semibold">
                        <component :is="item.symbol" :stroke-width="3" aria-hidden="true"
                                   :class="item.key === 'inherent' || item.key === 'residual' ? 'size-2.5 fill-ink' : 'size-3.5'" />
                        {{ item.label }}
                    </dt>
                    <template v-if="item.point">
                        <dd class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="font-display text-2xl font-extrabold tabular-nums">
                                {{ formatRisk(item.point.score) }} <span class="text-sm font-medium text-muted">/ {{ axes.max }}</span>
                            </span>
                            <span v-if="item.band" class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="item.band.style">{{ item.band.label }}</span>
                            <span class="ml-auto text-[13px] text-muted tabular-nums">{{ item.calculation?.formula }}</span>
                        </dd>
                        <dd class="mt-1 text-[13px] leading-5 text-muted">
                            <template v-if="item.key === 'preview'">Sin guardar</template>
                            <template v-else-if="item.point.assessed_on">
                                {{ item.key === 'projected' ? 'Borrador privado ·' : 'Evaluado el' }}
                                {{ formatDate.format(new Date(item.point.assessed_on)) }}
                            </template>
                            <span v-if="item.point.baseline_id && item.point.baseline_id !== inherent?.id"> · Inherente #{{ item.point.baseline_id }}</span>
                            <span v-if="item.delta" class="block">{{ item.delta }}</span>
                        </dd>
                        <dd v-if="item.key === 'residual' && pending" class="mt-1"><TStatus tone="warning">Verificación pendiente</TStatus></dd>
                    </template>
                    <dd v-else class="mt-1 text-muted">{{ item.key === 'projected' ? 'Sin borrador' : 'Sin evaluar' }}</dd>
                </div>
            </dl>
        </div>
        <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3 border-t border-line pt-4">
            <p class="text-[13px] font-semibold">Bandas orientativas</p>
            <ul class="flex flex-wrap gap-x-4 gap-y-2 text-xs">
                <li v-for="band in riskBands[method]" :key="band.label" class="flex items-center gap-1.5">
                    <span class="size-3.5 rounded-sm" :class="band.style" aria-hidden="true"></span>
                    <span class="font-medium">{{ band.label }}</span>
                    <span class="text-muted tabular-nums">{{ band.range }}</span>
                </li>
            </ul>
        </div>
    </div>
</template>
