<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(defineProps<{ value: number; label?: string }>(), { label: 'Avance' })
const percent = computed(() => Math.round(Math.min(100, Math.max(0, props.value))))
</script>

<template>
    <div class="flex items-center gap-2.5" role="progressbar" :aria-label="label"
        :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100">
        <div class="h-1.5 min-w-8 grow overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-brand motion-safe:transition-[width]" :style="{ width: percent + '%' }" />
        </div>
        <span class="min-w-10 text-right text-xs font-semibold text-ink tabular-nums">{{ percent }} %</span>
    </div>
</template>
