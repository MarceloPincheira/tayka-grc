<script setup lang="ts">
import { computed } from 'vue'
import { Circle, Diamond } from 'lucide-vue-next'
import { formatRisk, guidedRows, riskBand, type GuidedMethod, type GuidedPoint } from './guidedRisk'
import { sameCell } from './riskMatrix'

const props = defineProps<{
    method: GuidedMethod
    phase: 'inherent' | 'residual' | 'projected' | 'preview'
    point?: GuidedPoint | null
}>()

const labels = {
    inherent: { title: 'Matriz de riesgo inherente', pending: 'Sin evaluación inherente' },
    residual: { title: 'Matriz de riesgo residual actual', pending: 'Sin evaluación residual' },
    projected: { title: 'Matriz de riesgo residual proyectado', pending: 'Sin borrador' },
    preview: { title: 'Matriz de la vista previa', pending: 'Sin vista previa' },
}
const axes = computed(() => props.method === 'asset'
    ? { y: 'Amenaza', x: 'Vulnerabilidad', max: 80, scale: 4 }
    : { y: 'Probabilidad', x: 'Impacto', max: 25, scale: 5 })
const rows = computed(() => {
    const point = props.point
    const { y, x, max } = axes.value
    return guidedRows(props.method, point).map(row => ({
        likelihood: row.likelihood,
        cells: row.cells.map(cell => {
            const evaluated = !!point && sameCell(cell, point)
            const value = evaluated ? point.score : point?.factors ? cell.score : undefined
            const band = value === undefined ? undefined : riskBand(props.method, value)
            const score = value === undefined ? '—' : formatRisk(value)
            const description = [
                y + ' ' + cell.likelihood + ', ' + x.toLowerCase() + ' ' + cell.impact,
                band ? score + ' de ' + max + ', ' + band.label : 'Sin puntaje',
                ...(evaluated ? ['Valor de la fase en esta celda'] : []),
            ].join('. ')
            return { impact: cell.impact, description, score, band, evaluated }
        }),
    }))
})
</script>

<template>
    <fieldset class="mx-auto w-full max-w-lg min-w-0">
        <legend class="sr-only">{{ labels[phase].title }}</legend>
        <div v-if="point" class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-2">
            <span aria-hidden="true" class="ds-label rotate-180 justify-self-center [writing-mode:vertical-rl]">{{ axes.y }}</span>
            <div class="overflow-x-auto p-1">
                <div class="grid items-center gap-1.5 text-center tabular-nums"
                    :style="{ gridTemplateColumns: '1.25rem repeat(' + axes.scale + ', minmax(2.125rem, 1fr))' }">
                    <template v-for="row in rows" :key="row.likelihood">
                        <span aria-hidden="true" class="ds-label sticky left-0 z-10 bg-white">{{ row.likelihood }}</span>
                        <div v-for="cell in row.cells" :key="cell.impact" :title="cell.description" :data-assessment="cell.evaluated ? phase : undefined">
                            <span class="sr-only">{{ cell.description }}</span>
                            <span aria-hidden="true" :class="[cell.band?.style ?? 'bg-soft text-muted', cell.evaluated && 'inset-ring-2 inset-ring-ink']"
                                class="relative grid h-12 place-items-center rounded-lg text-xs font-semibold @md:text-sm">
                                {{ cell.score }}
                                <span v-if="cell.band" :data-band="cell.band.mark" class="absolute bottom-0.5 left-1 text-xs leading-none font-bold">{{ cell.band.mark }}</span>
                                <component v-if="cell.evaluated" :is="phase === 'inherent' ? Diamond : Circle"
                                    class="absolute right-1.5 top-1.5 size-2 fill-current" :stroke-width="3" />
                            </span>
                        </div>
                    </template>
                    <span aria-hidden="true"></span>
                    <span v-for="impact in axes.scale" :key="impact" aria-hidden="true" class="ds-label">{{ impact }}</span>
                </div>
            </div>
            <span aria-hidden="true" class="ds-label col-start-2 pl-6 text-center">{{ axes.x }}</span>
        </div>
        <p v-else class="rounded-lg bg-soft p-4 text-sm text-muted">{{ labels[phase].pending }}.</p>
    </fieldset>
</template>
