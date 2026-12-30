<script setup lang="ts">
import { computed } from 'vue'
import { progressPercent } from './progress'

const props = withDefaults(defineProps<{ value: number; label?: string }>(), { label: 'Avance' })
const percent = computed(() => progressPercent(props.value))
</script>

<template>
    <div class="flex items-center gap-2.5" role="progressbar" :aria-label="label"
        :aria-valuenow="percent.value" aria-valuemin="0" aria-valuemax="100">
        <div class="h-1.5 min-w-8 grow overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-brand motion-safe:transition-[width]" :style="{ width: percent.value + '%' }" />
        </div>
        <span class="min-w-10 text-right text-xs font-semibold whitespace-nowrap text-ink tabular-nums">{{ percent.label }}</span>
    </div>
</template>
