<script setup lang="ts">
import { CircleAlert, CircleCheck, CircleDashed, CircleX, Info } from 'lucide-vue-next'

const tones = {
    neutral: { icon: CircleDashed, style: 'bg-slate-100 text-slate-700' },
    success: { icon: CircleCheck, style: 'bg-success-soft text-success' },
    warning: { icon: CircleAlert, style: 'bg-warning-soft text-warning' },
    danger: { icon: CircleX, style: 'bg-danger-soft text-danger' },
    info: { icon: Info, style: 'bg-info-soft text-info' },
}

defineProps<{ tone: keyof typeof tones }>()
</script>

<template>
    <span class="ds-status inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs leading-4 font-semibold" :class="tones[tone].style">
        <component :is="tones[tone].icon" :size="14" class="shrink-0" aria-hidden="true" />
        <slot />
    </span>
</template>
