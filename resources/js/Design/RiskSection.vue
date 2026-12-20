<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import { Check, Circle, Diamond, Info, RotateCcw } from 'lucide-vue-next'
import TButton from './TButton.vue'

// Escala ilustrativa de la guía. Cada celda representa una combinación distinta.
const levels = [
    { label: 'Bajo', range: '1–4', style: 'bg-success-soft text-success' },
    { label: 'Medio', range: '5–10', style: 'bg-warning-soft text-warning' },
    { label: 'Alto', range: '11–16', style: 'bg-orange-200 text-orange-950' },
    { label: 'Crítico', range: '17–25', style: 'bg-rose-200 text-rose-950' },
]
const axis = [1, 2, 3, 4, 5]
const rows = [...axis].reverse().map(probability => ({
    probability,
    cells: axis.map(impact => {
        const score = probability * impact
        const level = levels[score <= 4 ? 0 : score <= 10 ? 1 : score <= 16 ? 2 : 3]
        return { probability, impact, score, level, id: probability + '-' + impact }
    }),
}))
const cells = rows.flatMap(row => row.cells)
const cellAt = (probability: number, impact: number) => rows[5 - probability].cells[impact - 1]
const current = cellAt(3, 5)
const reference = [
    { label: 'Riesgo inherente', symbol: Diamond, cell: cellAt(4, 5), draft: false, detail: 'Antes de considerar los controles.' },
    { label: 'Residual actual', symbol: Circle, cell: current, draft: false, detail: 'Evaluado el 12 nov 2026 con los controles verificados.' },
]
const initial = cellAt(2, 5)
const selected = ref(initial.id)
const projection = computed(() => cells.find(cell => cell.id === selected.value) ?? initial)
const comparisons = computed(() => {
    const delta = projection.value.score - current.score
    const points = Math.abs(delta) === 1 ? '1 punto' : Math.abs(delta) + ' puntos'
    const detail = delta === 0 ? 'Coincide con el residual actual.'
        : points + (delta > 0 ? ' más' : ' menos') + ' que el residual actual.'
    return [...reference, { label: 'Residual proyectado', symbol: Check, cell: projection.value, draft: true, detail }]
})
const groupId = useId()

function marker(id: string) {
    return reference.find(item => item.cell.id === id)
}

function describe(cell: typeof initial) {
    const label = marker(cell.id)?.label
    return [
        'Probabilidad ' + cell.probability + ', impacto ' + cell.impact,
        cell.score + ' de 25, ' + cell.level.label,
        label,
    ].filter(Boolean).join('. ')
}

function move(event: KeyboardEvent) {
    let { probability, impact } = projection.value
    switch (event.key) {
        case 'ArrowUp': probability++; break
        case 'ArrowDown': probability--; break
        case 'ArrowRight': impact++; break
        case 'ArrowLeft': impact--; break
        default: return
    }
    event.preventDefault()
    if (!axis.includes(probability) || !axis.includes(impact)) return
    selected.value = probability + '-' + impact
    document.getElementById(groupId + '-' + selected.value)?.focus()
}
</script>

<template>
    <section class="ds-panel @container" aria-labelledby="risk-scenario">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold tracking-wide text-brand uppercase">Escenario de ejemplo</p>
                <h2 id="risk-scenario" class="ds-title mt-1">Acceso no autorizado a la nómina</h2>
            </div>
            <TButton size="sm" variant="secondary" :disabled="selected === initial.id" @click="selected = initial.id">
                <template #icon><RotateCcw /></template>Restablecer proyección
            </TButton>
        </div>
        <p id="risk-help" class="ds-description">Elige una celda o usa las flechas del teclado para cambiar la proyección del borrador.</p>

        <div class="mt-6 grid items-center gap-6 @3xl:grid-cols-[1.2fr_1fr] @3xl:gap-8">
            <fieldset class="min-w-0" aria-describedby="risk-help" @keydown="move">
                <legend class="sr-only">Matriz de riesgo proyectado</legend>
                <div class="mx-auto grid max-w-lg grid-cols-[auto_1fr] items-center gap-2">
                    <span aria-hidden="true" class="ds-label rotate-180 justify-self-center [writing-mode:vertical-rl]">Probabilidad</span>
                    <div class="grid grid-cols-[1rem_repeat(5,minmax(0,1fr))] items-center gap-1.5 text-center tabular-nums @md:gap-2">
                        <template v-for="row in rows" :key="row.probability">
                            <span aria-hidden="true" class="ds-label">{{ row.probability }}</span>
                            <label v-for="cell in row.cells" :key="cell.id" class="relative cursor-pointer" :title="describe(cell)">
                                <input :id="groupId + '-' + cell.id" v-model="selected" :value="cell.id" type="radio"
                                       :name="groupId" :aria-label="describe(cell)" class="peer absolute inset-0 z-10 size-full cursor-pointer opacity-0" />
                                <span aria-hidden="true" :class="cell.level.style"
                                      class="relative grid h-11 place-items-center rounded-lg font-semibold peer-hover:inset-ring-1 peer-hover:inset-ring-ink/50 peer-checked:inset-ring-2 peer-checked:inset-ring-ink peer-focus-visible:outline-2 peer-focus-visible:outline-offset-1 peer-focus-visible:outline-brand @md:h-14 @md:text-base">
                                    {{ cell.score }}
                                    <component v-if="marker(cell.id)" :is="marker(cell.id)?.symbol" :size="8"
                                               class="absolute top-1.5 left-1.5 fill-ink text-ink" />
                                    <Check v-if="selected === cell.id" :size="12" :stroke-width="3" class="absolute right-1 bottom-1 text-ink" />
                                </span>
                            </label>
                        </template>
                        <span aria-hidden="true"></span>
                        <span v-for="impact in axis" :key="impact" aria-hidden="true" class="ds-label">{{ impact }}</span>
                    </div>
                    <span aria-hidden="true" class="ds-label col-start-2 pl-6 text-center">Impacto</span>
                </div>
            </fieldset>

            <dl class="grid min-w-0 gap-4">
                <div v-for="item in comparisons" :key="item.label"
                     :class="item.draft ? 'rounded-xl border border-brand/25 bg-teal-50/60 p-4' : 'first:border-b first:border-line first:pb-4'"
                     :aria-live="item.draft ? 'polite' : undefined" :aria-atomic="item.draft || undefined">
                    <dt class="flex items-center gap-2 font-semibold">
                        <component :is="item.symbol" :size="item.draft ? 15 : 10" :stroke-width="3"
                                   aria-hidden="true" :class="!item.draft && 'fill-ink'" />{{ item.label }}
                    </dt>
                    <dd class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-display text-2xl font-extrabold tabular-nums">{{ item.cell.score }}<span class="text-sm font-medium text-muted"> / 25</span></span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="item.cell.level.style">{{ item.cell.level.label }}</span>
                        <span class="ml-auto text-[13px] text-muted tabular-nums">{{ item.cell.probability }} × {{ item.cell.impact }}</span>
                    </dd>
                    <dd class="mt-1 text-[13px] leading-5 text-muted">{{ item.detail }}</dd>
                </div>
            </dl>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-3 border-t border-line pt-5">
            <h3 class="font-sans text-[13px] font-semibold tracking-normal">Escala ilustrativa</h3>
            <ul class="flex flex-wrap gap-x-4 gap-y-2 text-xs">
                <li v-for="level in levels" :key="level.label" class="flex items-center gap-1.5">
                    <span class="size-3.5 rounded-sm" :class="level.style" aria-hidden="true"></span>
                    <span class="font-medium">{{ level.label }}</span>
                    <span class="text-muted tabular-nums">{{ level.range }}</span>
                </li>
            </ul>
        </div>
        <p class="mt-4 flex gap-2 rounded-lg bg-soft p-3 text-[13px] leading-5 text-muted">
            <Info :size="16" aria-hidden="true" class="mt-0.5 shrink-0 text-brand" />
            La proyección es una estimación. Aunque se apruebe la mejora, el residual actual se mantiene en 15 hasta la próxima evaluación con evidencia.
        </p>
    </section>
</template>
