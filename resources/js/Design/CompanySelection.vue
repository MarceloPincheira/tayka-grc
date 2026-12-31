<script setup lang="ts">
import { computed } from 'vue'

const selection = defineModel<number[]>({ required: true })
const props = defineProps<{
    companies: { id:number; name:string; country?:string }[]
    label?:string
    name?:string
}>()
const ids = computed(() => props.companies.map(company => company.id))
const count = computed(() => ids.value.filter(id => selection.value.includes(id)).length)
</script>

<template>
    <fieldset class="min-w-0 rounded-lg border border-line px-3 pb-3">
        <legend class="px-1 text-sm font-medium">{{ label ?? 'Empresas a las que aplica' }}</legend>
        <div class="flex flex-wrap items-center justify-between gap-x-3">
            <label v-if="ids.length > 1" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg px-2 font-medium hover:bg-soft">
                <input type="checkbox" class="size-4 shrink-0 accent-brand" :checked="count === ids.length"
                    :indeterminate="count > 0 && count < ids.length"
                    @change="selection = count === ids.length ? [] : [...ids]">
                Todas las empresas
            </label>
            <span aria-live="polite" class="px-2 py-2 text-xs text-muted">{{ count }} de {{ ids.length }} seleccionadas</span>
        </div>
        <div class="grid max-h-56 gap-1 overflow-y-auto border-t border-line pt-1 sm:grid-cols-2">
            <label v-for="company in companies" :key="company.id"
                class="flex min-h-11 min-w-0 cursor-pointer items-start gap-2 rounded-lg p-2 font-medium hover:bg-soft has-checked:bg-brand/10 has-checked:text-brand">
                <input v-model="selection" type="checkbox" class="mt-0.5 size-4 shrink-0 accent-brand" :name="name ? name + '[]' : undefined" :value="company.id">
                <span class="min-w-0 wrap-anywhere">{{ company.name }}<span v-if="company.country" class="block text-xs font-normal text-muted">{{ company.country }}</span></span>
            </label>
        </div>
        <p v-if="!count" role="status" class="pt-2 text-sm text-muted">Selecciona al menos una empresa.</p>
    </fieldset>
</template>
