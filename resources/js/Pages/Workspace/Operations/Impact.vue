<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { impact, type Edge } from './impact'
import type { Option, Origin } from './types'

const props = defineProps<{ origin: string; nodes: Record<string, Origin>; edges: Edge[]; companies: Option[] }>()
const selected = ref(props.origin)
const current = computed(() => props.nodes[selected.value])
const results = computed(() => impact(selected.value, props.edges, Object.keys(props.nodes)))
</script>

<template>
    <section v-if="current" class="grid min-w-0 gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="ds-title">{{ current.name }}</h3>
            <button v-if="selected !== origin" type="button" class="text-brand underline" @click="selected = origin">Volver al origen</button>
        </div>
        <Link v-if="selected !== origin" :href="current.url" class="w-fit font-semibold text-brand underline">Abrir ficha</Link>
        <p v-if="current.expired" class="text-muted">Versión de respaldo vencida el {{ current.expired }}</p>
        <p v-if="current.verified !== undefined" class="text-muted">
            Empresa · {{ current.verified ? 'Verificada' : 'Verificación pendiente' }} ·
            Consolidado · {{ current.group == null ? 'Alcance parcial' : current.group ? 'Verificado' : 'Verificación pendiente' }}
        </p>
        <p v-if="!results.length" class="text-muted">Sin relaciones visibles para este registro.</p>
        <article v-for="result in results" :key="result.id" class="grid gap-1 border-t border-line py-3">
            <span class="text-sm text-muted">{{ result.path.slice(0, -1).map(key => nodes[key].name).join(' → ') }} · {{ result.reason }}</span>
            <div class="flex flex-wrap gap-x-4 gap-y-1">
                <Link :href="nodes[result.id].url" class="font-semibold text-brand underline">{{ nodes[result.id].name }}</Link>
                <button type="button" class="text-sm text-brand underline" @click="selected = result.id"
                    :aria-label="'Explorar desde ' + nodes[result.id].name">Explorar desde aquí</button>
            </div>
            <p class="text-sm text-muted">
                {{ companies.find(company => company.id === nodes[result.id].company_id)?.name }}
                {{ nodes[result.id].owner }}
                <span v-if="nodes[result.id].expired"> · Versión vencida el {{ nodes[result.id].expired }}</span>
            </p>
        </article>
    </section>
</template>
