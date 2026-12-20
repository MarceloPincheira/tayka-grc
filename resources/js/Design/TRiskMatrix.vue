<script setup lang="ts">
import { computed, useId } from 'vue'
import { Check, Circle, Diamond } from 'lucide-vue-next'
import TStatus from './TStatus.vue'
import { axis, difference, level, levels, sameCell, score, validPoint, type RiskPoint } from './riskMatrix'

const props = defineProps<{
    scale: number
    inherent?: RiskPoint | null
    residual?: RiskPoint | null
    projected?: RiskPoint | null
    pending?: boolean
    editable?: boolean
}>()
const emit = defineEmits<{ select: [point: RiskPoint] }>()
const groupId = useId()
const interactive = computed(() => props.editable && props.scale <= 10)
const formatDate = new Intl.DateTimeFormat('es', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' })
const comparisons = computed(() => [
    { key: 'inherent', label: 'Riesgo inherente', symbol: Diamond, point: props.inherent },
    { key: 'residual', label: 'Residual actual', symbol: Circle, point: props.residual },
    { key: 'projected', label: 'Residual proyectado', symbol: Check, point: props.projected },
].map(item => ({ ...item, level: item.point && level(item.point) })))
const delta = computed(() => props.residual && props.projected && difference(props.residual, props.projected))

function ticks(key: 'likelihood' | 'impact') {
    return axis(props.scale, comparisons.value.flatMap(({ point }) => point?.scale === props.scale ? [point[key]] : []))
}
const columns = computed(() => ticks('impact'))
const rows = computed(() => ticks('likelihood').reverse().map(likelihood => ({
    likelihood,
    cells: columns.value.map(impact => {
        const point = { likelihood, impact, scale: props.scale }
        const markers = comparisons.value.filter(item => sameCell(point, item.point))
        const band = level(point)
        const description = [
            'Probabilidad ' + likelihood + ', impacto ' + impact,
            score(point) + ' de ' + props.scale ** 2 + (band ? ', ' + band.label : ''),
            ...markers.map(item => item.label),
        ].join('. ')
        return { point, description, style: band?.style, id: groupId + '-' + likelihood + '-' + impact }
    }),
})))

function move(event: KeyboardEvent, { likelihood, impact, scale }: RiskPoint) {
    switch (event.key) {
        case 'ArrowUp': likelihood++; break
        case 'ArrowDown': likelihood--; break
        case 'ArrowRight': impact++; break
        case 'ArrowLeft': impact--; break
        default: return
    }
    event.preventDefault()
    const point = { likelihood, impact, scale }
    if (!validPoint(point)) return
    emit('select', point)
    document.getElementById(groupId + '-' + likelihood + '-' + impact)?.focus()
}
</script>

<template>
    <div class="@container min-w-0">
        <p v-if="interactive" :id="groupId + '-help'" class="ds-description">
            Elige una celda o usa las flechas del teclado para cambiar la proyección del borrador.
        </p>
        <p v-else-if="scale > 10" :id="groupId + '-help'" class="ds-description">
            Vista resumida de {{ scale }} × {{ scale }}. Los ejes muestran una selección de valores y las coordenadas de las evaluaciones.
        </p>
        <div class="grid min-w-0 items-center gap-6 @3xl:grid-cols-[1.2fr_1fr] @3xl:gap-8" :class="{ 'mt-5': interactive || scale > 10 }">
            <fieldset class="min-w-0" :aria-describedby="interactive || scale > 10 ? groupId + '-help' : undefined">
                <legend class="sr-only">{{ interactive ? 'Matriz de riesgo proyectado' : 'Matriz de riesgo' }}</legend>
                <div class="mx-auto grid max-w-lg grid-cols-[auto_minmax(0,1fr)] items-center gap-2">
                    <span aria-hidden="true" class="ds-label rotate-180 justify-self-center [writing-mode:vertical-rl]">Probabilidad</span>
                    <div class="overflow-x-auto p-1">
                        <div class="grid items-center gap-1.5 text-center tabular-nums"
                             :style="{ gridTemplateColumns: (scale > 10 ? '2rem' : '1.25rem') + ' repeat(' + columns.length + ', minmax(' + (scale > 10 ? '3.5rem' : '2.25rem') + ', 1fr))' }">
                            <template v-for="row in rows" :key="row.likelihood">
                                <span aria-hidden="true" class="ds-label sticky left-0 z-20 bg-white">{{ row.likelihood }}</span>
                                <div v-for="cell in row.cells" :key="cell.id" class="relative" :title="cell.description">
                                    <input v-if="interactive" :id="cell.id" :checked="sameCell(cell.point, projected)" type="radio"
                                           :name="groupId" :aria-label="cell.description" class="peer absolute inset-0 z-10 size-full cursor-pointer opacity-0"
                                           @change="emit('select', cell.point)" @keydown="move($event, cell.point)" />
                                    <span v-else class="sr-only">{{ cell.description }}</span>
                                    <span aria-hidden="true" :class="[cell.style ?? 'bg-soft text-ink', sameCell(cell.point, projected) && 'inset-ring-2 inset-ring-ink',
                                              scale === 5 && '@md:h-14 @md:text-base']"
                                          class="relative grid h-11 place-items-center rounded-lg font-semibold peer-hover:inset-ring-1 peer-hover:inset-ring-ink/50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-1 peer-focus-visible:outline-brand">
                                        {{ score(cell.point) }}
                                        <Diamond v-if="sameCell(cell.point, inherent)" :size="8" class="absolute top-1 left-1 fill-ink text-ink" />
                                        <Circle v-if="sameCell(cell.point, residual)" :size="8" class="absolute top-1 right-1 fill-ink text-ink" />
                                        <Check v-if="sameCell(cell.point, projected)" :size="12" :stroke-width="3" class="absolute right-1 bottom-0.5 text-ink" />
                                    </span>
                                </div>
                            </template>
                            <span aria-hidden="true"></span>
                            <span v-for="impact in columns" :key="impact" aria-hidden="true" class="ds-label">{{ impact }}</span>
                        </div>
                    </div>
                    <span aria-hidden="true" class="ds-label col-start-2 pl-6 text-center">Impacto</span>
                </div>
            </fieldset>

            <dl class="grid min-w-0 gap-4">
                <div v-for="item in comparisons" :key="item.key"
                     :class="item.key === 'projected' ? 'rounded-xl border border-brand/25 bg-teal-50/60 p-4' : 'first:border-b first:border-line first:pb-4'"
                     :aria-live="item.key === 'projected' ? 'polite' : undefined" :aria-atomic="item.key === 'projected' || undefined">
                    <dt class="flex items-center gap-2 font-semibold">
                        <component :is="item.symbol" :size="item.key === 'projected' ? 15 : 10" :stroke-width="3"
                                   aria-hidden="true" :class="item.key !== 'projected' && 'fill-ink'" />{{ item.label }}
                    </dt>
                    <template v-if="item.point">
                        <dd class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="font-display text-2xl font-extrabold tabular-nums">{{ score(item.point) }} <span class="text-sm font-medium text-muted">/ {{ item.point.scale ** 2 }}</span></span>
                            <span v-if="item.level" class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="item.level.style">{{ item.level.label }}</span>
                            <span class="ml-auto text-[13px] text-muted tabular-nums">{{ item.point.likelihood }} × {{ item.point.impact }}</span>
                        </dd>
                        <dd class="mt-1 text-[13px] leading-5 text-muted">
                            <template v-if="item.point.assessed_on">
                                {{ item.key === 'projected' ? 'Borrador privado ·' : 'Evaluado el' }}
                                {{ formatDate.format(new Date(item.point.assessed_on)) }}
                            </template>
                            <template v-else-if="item.key === 'inherent'">Antes de considerar los controles.</template>
                            <template v-else-if="item.key === 'projected' && editable">Vista previa sin guardar</template>
                            <span v-if="item.point.scale !== scale" class="block">Otra escala · {{ item.point.scale }} × {{ item.point.scale }}</span>
                            <span v-if="item.key === 'projected' && delta" class="block">{{ delta }}</span>
                        </dd>
                        <dd v-if="item.key === 'residual' && pending" class="mt-1"><TStatus tone="warning">Verificación pendiente</TStatus></dd>
                    </template>
                    <dd v-else class="mt-1 text-muted">{{ item.key === 'projected' ? 'Sin borrador' : 'Sin evaluar' }}</dd>
                </div>
            </dl>
        </div>
        <div v-if="scale === 5" class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3 border-t border-line pt-4">
            <h3 class="font-sans text-[13px] font-semibold tracking-normal">Escala ilustrativa</h3>
            <ul class="flex flex-wrap gap-x-4 gap-y-2 text-xs">
                <li v-for="band in levels" :key="band.label" class="flex items-center gap-1.5">
                    <span class="size-3.5 rounded-sm" :class="band.style" aria-hidden="true"></span>
                    <span class="font-medium">{{ band.label }}</span>
                    <span class="text-muted tabular-nums">{{ band.range }}</span>
                </li>
            </ul>
        </div>
    </div>
</template>
