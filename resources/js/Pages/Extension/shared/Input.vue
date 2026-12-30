<script setup lang="ts">
import { ref } from 'vue'
import TField from '../../../Design/TField.vue'
import type { Item } from './types'
const props = defineProps<{
    label: string
    name: string
    type?: 'text' | 'textarea' | 'number' | 'date' | 'file' | 'select' | 'many'
    initial?: string | number | null
    selected?: number[]
    values?: Item[]
    choices?: string[]
    optional?: boolean
    min?: number
    max?: number
    hint?: string
    fixed?: number
}>()
const emit = defineEmits<{ change: [value: string] }>()
const value = ref(String(props.initial ?? ''))
</script>

<template>
    <fieldset v-if="type === 'many'" class="min-w-0 rounded-lg border border-line px-3 py-2">
        <legend class="px-1 text-sm font-medium">{{ label }}</legend>
        <div class="grid max-h-44 gap-1 overflow-y-auto">
            <label v-for="entry in values" :key="entry.id" class="flex items-center gap-2 py-1 text-sm">
                <input
                    type="checkbox"
                    :name="name + '[]'"
                    :value="entry.id"
                    :checked="entry.id === fixed || selected?.includes(entry.id)"
                    :disabled="entry.id === fixed"
                    class="size-4 shrink-0 accent-brand"
                />
                {{ entry.name }}{{ entry.criticality ? ' · ' + entry.criticality : '' }}
            </label>
            <input v-if="fixed" type="hidden" :name="name + '[]'" :value="fixed" />
            <p v-if="!values?.length" class="text-sm text-muted">Sin opciones disponibles</p>
        </div>
    </fieldset>
    <TField
        v-else-if="!type || type === 'text'"
        v-model="value"
        :label="label"
        :name="name"
        :hint="hint"
        :required="!optional"
    />
    <label v-else class="grid min-w-0 content-start gap-1.5 text-sm font-medium">
        {{ label }}
        <select
            v-if="type === 'select'"
            v-model="value"
            :required="!optional"
            :name="name"
            class="ds-input w-full min-w-0 truncate font-normal"
            @change="emit('change', value)"
        >
            <option value="" :disabled="!optional">Seleccionar…</option>
            <option v-for="entry in values" :key="entry.id" :value="String(entry.id)">{{ entry.name }}</option>
            <option v-for="choice in choices" :key="choice" :value="choice">{{ choice }}</option>
        </select>
        <textarea
            v-else-if="type === 'textarea'"
            v-model="value"
            :name="name"
            :required="!optional"
            rows="3"
            class="ds-input h-auto min-h-24 w-full font-normal"
            @input="emit('change', ($event.target as HTMLTextAreaElement).value)"
        ></textarea>
        <input
            v-else-if="type === 'file'"
            :name="name"
            type="file"
            :required="!optional"
            accept=".pdf,.png,.jpg,.jpeg,.txt"
            class="ds-input w-full min-w-0 font-normal"
        />
        <input
            v-else
            v-model="value"
            :name="name"
            :type="type"
            :min="min"
            :max="max"
            :required="!optional"
            class="ds-input w-full min-w-0 font-normal"
        />
        <span v-if="hint || type === 'file'" class="text-xs font-normal text-muted">
            {{ hint || 'PDF, JPG, PNG o TXT de hasta 3 MB' }}
        </span>
    </label>
</template>
