<script setup lang="ts">
import type { Option } from './models'
defineProps<{ label: string; name: string; options?: Option[]; selected?: number[]; empty?: string }>()
</script>
<template>
    <fieldset class="grid min-w-0 gap-2 sm:col-span-2">
        <legend class="mb-2 font-medium">{{ label }}</legend>
        <div v-if="options?.length" class="grid max-h-44 gap-x-4 gap-y-1 overflow-y-auto rounded-lg border border-line p-3 md:grid-cols-2">
            <label class="flex cursor-pointer items-start gap-2 rounded-lg p-1 hover:bg-soft" v-for="o in options" :key="o.id">
                <input class="mt-0.5 size-4 shrink-0 accent-brand" type="checkbox" :name="name + '[]'" :value="o.id" :checked="selected?.includes(o.id)" />
                <span>{{ o.name }} <span class="text-xs text-muted">#{{ o.id }}</span></span>
            </label>
        </div>
        <p v-else class="text-sm text-muted">{{ empty || 'Sin opciones disponibles en esta empresa.' }}</p>
    </fieldset>
</template>
