<script setup lang="ts">
import { computed } from 'vue'
import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-vue-next'
import type { TableOrder } from './tableSort'

const props = withDefaults(defineProps<{
    order: TableOrder
    column: string
    label: string
    as?: 'th' | 'div'
}>(), { as: 'th' })
const direction = computed(() => props.order.direction(props.column))
const icons = { ascending: ArrowUp, descending: ArrowDown, none: ArrowUpDown }
const action = computed(() => 'Ordenar por ' + props.label + (direction.value === 'ascending' ? ' de mayor a menor' : ' de menor a mayor'))
</script>

<template>
    <component :is="as" :scope="as === 'th' ? 'col' : undefined"
        :aria-sort="as === 'th' ? direction : undefined">
        <button type="button" :title="action" :aria-label="as === 'div' ? action : label"
            :aria-description="as === 'div' && direction !== 'none' ? (direction === 'ascending' ? 'Orden ascendente' : 'Orden descendente') : undefined"
            class="inline-flex min-h-7 max-w-full cursor-pointer items-center gap-1 rounded-sm align-middle text-inherit hover:underline focus-visible:outline-2 focus-visible:outline-brand"
            :class="{ 'font-bold underline underline-offset-4': direction !== 'none' }"
            @click="order.toggle(column)">
            <span class="min-w-0 text-left wrap-break-word"><slot>{{ label }}</slot></span>
            <component :is="icons[direction]" :size="14" class="shrink-0 print:hidden" aria-hidden="true" />
        </button>
    </component>
</template>
