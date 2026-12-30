<script setup lang="ts">
import type { Entry } from '../Organization/organization'

defineProps<{ label: string, options: Entry[], empty?: string, disabled?: boolean, describedBy?: string }>()
const value = defineModel<number | null>({ required: true })
</script>

<template>
    <label class="grid min-w-0 content-start gap-1.5 font-medium">
        {{ label }}
        <select v-model="value" :required="!empty" :disabled="disabled" :aria-describedby="describedBy"
            class="ds-input w-full min-w-0 truncate font-normal disabled:bg-soft">
            <option :value="null" :disabled="!empty">{{ empty || 'Seleccionar…' }}</option>
            <option v-for="entry in options" :key="entry.id" :value="entry.id">{{ entry.name }}</option>
        </select>
    </label>
</template>
