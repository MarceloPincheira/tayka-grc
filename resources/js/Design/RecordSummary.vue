<script setup lang="ts">
defineProps<{ facts: { label: string; value: string | number }[] }>()
</script>

<template>
    <div class="@container rounded-xl border border-line bg-soft p-4">
        <div v-if="$slots.status || $slots.default" class="flex flex-wrap items-center justify-between gap-3">
            <div v-if="$slots.status" class="flex min-w-0 flex-wrap items-center gap-2"><slot name="status"/></div>
            <slot/>
        </div>
        <dl v-if="facts.length" class="grid grid-cols-2 gap-x-5 gap-y-3"
            :class="[
                ($slots.status || $slots.default) && 'mt-3 border-t border-line pt-3',
                facts.length === 3 ? '@md:grid-cols-3' : facts.length >= 4 ? '@lg:grid-cols-4' : '',
            ]">
            <div v-for="fact in facts" :key="fact.label" class="min-w-0">
                <dt class="text-xs font-medium text-muted">{{ fact.label }}</dt>
                <dd class="mt-1 font-semibold tabular-nums wrap-anywhere text-ink">{{ fact.value }}</dd>
            </div>
        </dl>
    </div>
</template>
