<script setup lang="ts">
defineProps<{ bands: { label: string, mark: string, range: string, style: string }[] }>()
</script>

<template>
    <ul v-if="bands.length" class="flex flex-wrap gap-x-4 gap-y-2 text-xs">
        <li v-for="band in bands" :key="band.label" class="flex items-center gap-1.5">
            <span class="grid size-5 place-items-center rounded-sm font-bold" :class="band.style" :data-band="band.mark" aria-hidden="true">{{ band.mark }}</span>
            <span class="font-medium">{{ band.label }}</span>
            <span class="text-muted tabular-nums">{{ band.range }}</span>
        </li>
    </ul>
</template>
