<script setup lang="ts">
import { computed } from 'vue'
import { Check, Circle, Diamond, Pencil } from 'lucide-vue-next'
import TStatus from './TStatus.vue'
import TGuidedRiskGrid from './TGuidedRiskGrid.vue'
import {
    controlFactor, formatRisk, guidedDifference, riskBand, riskBands,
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
const maximum = computed(() => props.method === 'asset' ? 80 : 25)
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

const comparisons = computed(() => ([
    { key: 'inherent', label: 'Riesgo inherente', point: props.inherent, symbol: Diamond },
    { key: 'residual', label: 'Residual actual', point: props.residual, symbol: Circle },
    { key: 'projected', label: 'Residual proyectado', point: props.projected, symbol: Check },
    { key: 'preview', label: 'Vista previa · ' + previewNames[props.kind ?? 'simulacion'], point: props.preview, symbol: Pencil },
] as const).filter(item => item.key !== 'preview' || item.point).map(item => ({
    ...item,
    band: item.point && riskBand(props.method, item.point.score),
    calculation: item.point && calculation(item.point),
    delta: props.residual && item.point && (item.key === 'projected' || (item.key === 'preview' && props.kind === 'simulacion'))
        ? guidedDifference(props.residual, item.point) ?? 'Usa otra evaluación inherente de referencia.'
        : undefined,
})))

</script>

<template>
    <div class="@container min-w-0">
        <div class="grid min-w-0 items-start gap-4 @2xl:grid-cols-2">
            <article v-for="item in comparisons" :key="item.key" class="min-w-0 rounded-xl border border-line p-3 @md:p-4">
                <dl>
                    <div :aria-live="item.key === 'preview' ? 'polite' : undefined">
                        <dt class="flex items-center gap-2 font-semibold">
                            <component :is="item.symbol" :stroke-width="3" aria-hidden="true"
                                :class="item.key === 'inherent' || item.key === 'residual' ? 'size-2.5 fill-ink' : 'size-3.5'" />
                            {{ item.label }}
                        </dt>
                        <template v-if="item.point">
                            <dd class="mt-1 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                <span class="font-display text-2xl font-extrabold tabular-nums">
                                    {{ formatRisk(item.point.score) }} <span class="text-sm font-medium text-muted">/ {{ maximum }}</span>
                                </span>
                                <span v-if="item.band" class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="item.band.style">{{ item.band.label }}</span>
                            </dd>
                            <dd v-if="item.calculation" class="mt-1 text-[13px] text-muted tabular-nums">{{ item.calculation.formula }}</dd>
                            <dd v-if="item.calculation" class="text-xs text-muted">{{ item.calculation.caption }}</dd>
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
                        <dd v-else-if="item.key === 'projected'" class="mt-1 text-muted">Sin borrador</dd>
                    </div>
                </dl>
                <TGuidedRiskGrid v-if="item.key === 'inherent' || item.key === 'residual'" class="mt-3"
                    :method :phase="item.key" :point="item.point" />
                <details v-else-if="item.point" class="mt-2">
                    <summary class="cursor-pointer text-sm font-semibold text-brand">{{ item.key === 'preview' ? 'Ver matriz de la vista previa' : 'Ver matriz proyectada' }}</summary>
                    <TGuidedRiskGrid class="mt-3" :method :phase="item.key" :point="item.point" />
                </details>
            </article>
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
