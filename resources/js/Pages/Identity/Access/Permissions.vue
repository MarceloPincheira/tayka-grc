<script setup lang="ts">
import type { Operations } from './access'
defineProps<{ operations: Operations, permissions: string[], label: string, open?: boolean }>()
</script>

<template>
    <details v-if="permissions.length" :open class="min-w-0 text-sm">
        <summary class="cursor-pointer py-1 font-semibold text-brand">{{ label }} · {{ permissions.length }}</summary>
        <ul class="mt-1 grid gap-2 border-l-2 border-line pl-3">
            <li v-for="key in permissions" :key class="grid gap-0.5">
                <span>{{ operations[key] ? operations[key].resource + ' · ' + operations[key].label : key }}</span>
                <span v-if="operations[key]?.condition" class="text-xs text-muted">{{ operations[key].condition }}</span>
            </li>
        </ul>
    </details>
</template>
