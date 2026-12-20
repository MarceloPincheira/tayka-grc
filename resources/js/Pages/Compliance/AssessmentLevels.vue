<script setup lang="ts">
import { maturityLevels, maturityScale } from './maturityScale'
import type { Assessment } from './types'

defineProps<{ assessment: Assessment }>()
</script>

<template>
    <dl v-if="assessment.current_level !== null && assessment.target_level !== null"
        class="grid gap-2 tabular-nums" :class="assessment.projected_level === null ? 'grid-cols-3' : 'grid-cols-2 sm:grid-cols-4'">
        <template v-for="level in maturityLevels" :key="level.field">
            <div v-if="assessment[level.field] !== null">
                <dt class="ds-label">{{ level.label }}</dt>
                <dd class="text-lg font-bold" :class="{ 'text-brand': level.field === 'current_level' }">{{ assessment[level.field] }} de 5</dd>
            </div>
        </template>
        <div><dt class="ds-label">Brecha</dt><dd class="text-lg font-bold">{{ assessment.target_level - assessment.current_level }}</dd></div>
    </dl>
    <p v-if="assessment.projected_level === null" class="whitespace-pre-line">{{ assessment.justification }}</p>
    <div v-else class="grid gap-2">
        <p v-for="level in maturityLevels" :key="level.reason" class="grid gap-1 sm:grid-cols-[10rem_1fr] sm:gap-3">
            <strong>{{ level.label }} · {{ maturityScale.find(item => item.level === assessment[level.field])?.name }}</strong>
            <span class="whitespace-pre-line">{{ assessment[level.reason] }}</span>
        </p>
    </div>
</template>
