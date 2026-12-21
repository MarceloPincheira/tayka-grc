<script setup lang="ts">
import { computed, ref } from 'vue'
import { normalizeSearch, type Option } from '../models'
const props = defineProps<{ label: string; name: string; options?: Option[]; selected?: number[]; empty?: string }>()
const checked = defineModel<number[]>()
const query = ref('')
const term = computed(() => (props.options?.length ?? 0) > 8 ? normalizeSearch(query.value) : '')
const matches = computed(() => new Set(props.options?.filter(item =>
    normalizeSearch('#' + item.id + ' ' + item.name).includes(term.value)).map(item => item.id)))
</script>
<template>
    <fieldset class="grid min-w-0 gap-2 sm:col-span-2">
        <legend class="mb-2 font-medium">{{ label }}</legend>
        <template v-if="options?.length">
            <label v-if="options.length > 8" class="grid gap-1.5 text-xs font-medium text-muted">
                Filtrar por nombre o número
                <input v-model="query" type="search" class="ds-input w-full" :aria-label="'Filtrar por nombre o número · ' + label" @keydown.enter.prevent />
            </label>
            <p v-if="term" role="status" class="text-xs text-muted">
                {{ matches.size ? matches.size + ' de ' + options.length + ' opciones' : 'Sin coincidencias.' }} Se mantienen las selecciones ocultas.
            </p>
            <div v-show="matches.size" class="grid max-h-44 gap-x-4 gap-y-1 overflow-y-auto rounded-lg border border-line p-3 md:grid-cols-2">
                <label v-for="o in options" :key="o.id" v-show="matches.has(o.id)" class="flex min-h-8 cursor-pointer items-start gap-2 rounded-lg p-1 hover:bg-soft">
                    <input v-if="checked" v-model="checked" class="mt-0.5 size-4 shrink-0 accent-brand" type="checkbox" :name="name + '[]'" :value="o.id" />
                    <input v-else class="mt-0.5 size-4 shrink-0 accent-brand" type="checkbox" :name="name + '[]'" :value="o.id" :checked="selected?.includes(o.id)" />
                    <span>{{ o.name }} <span class="text-xs text-muted">#{{ o.id }}</span></span>
                </label>
            </div>
        </template>
        <p v-else class="text-sm text-muted">{{ empty || 'Sin opciones disponibles en esta empresa.' }}</p>
    </fieldset>
</template>
