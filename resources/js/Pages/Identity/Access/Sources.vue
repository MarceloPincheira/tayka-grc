<script setup lang="ts">
import { computed, ref } from 'vue'
import TField from '../../../Design/TField.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import { useTableSort } from '../../../Design/tableSort'
import { dateTime, nameOf, normalize, type Entry } from '../Organization/organization'
import { scopeNames, type Operations, type Source } from './access'
import Permissions from './Permissions.vue'

const props = defineProps<{ sources: Source[], operations: Operations, companies: Entry[] }>()
const search = ref('')
function scope(source: Source) {
    return [
        source.company_id ? nameOf(props.companies, source.company_id) : scopeNames.G,
        source.scope_type && (props.operations[source.scope_type + '.view']?.resource ?? source.scope_type),
        source.resource_id && '#' + source.resource_id,
    ].filter(Boolean).join(' · ')
}
const visible = computed(() => props.sources.flatMap(source => {
    const term = normalize(search.value.trim())
    if (!term || normalize(source.source + ' ' + scope(source)).includes(term)) return [source]
    const permissions = source.permissions.filter(key => {
        const op = props.operations[key]
        return normalize([key, op?.label, op?.resource, op?.area].join(' ')).includes(term)
    })
    return permissions.length ? [{ ...source, permissions }] : []
}))
const order = useTableSort(() => visible.value, {
    source: item => item.source, scope: item => [scope(item), item.starts_at, item.ends_at], permissions: item => item.permissions.length,
})
</script>

<template>
    <section class="ds-panel mb-5 grid gap-4 wrap-anywhere">
        <header class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_18rem]">
            <div>
                <h2 class="ds-title">Accesos vigentes</h2>
                <p class="ds-description">Cada origen concede acceso por separado. Las condiciones de cada operación se verifican al usarla.</p>
            </div>
            <TField v-model="search" type="search" label="Buscar origen o permiso" />
        </header>
        <p v-if="!visible.length" role="status" class="text-muted">{{ search ? 'Sin coincidencias.' : 'No tienes permisos adicionales vigentes.' }}</p>
        <div v-else class="flex flex-wrap gap-x-4 rounded-lg bg-soft px-3 py-2 text-xs font-semibold text-muted md:grid md:grid-cols-3">
            <TSortHeader as="div" :order column="source" label="Origen" />
            <TSortHeader as="div" :order column="scope" label="Alcance y vigencia" />
            <TSortHeader as="div" :order column="permissions" label="Permisos" />
        </div>
        <article v-for="(source,index) in order.rows.value" :key="[source.source,source.grant_id,index].join('-')"
            class="grid grid-cols-1 gap-3 border-b border-line pb-3 last:border-b-0 md:grid-cols-3 md:px-3">
            <div>
                <h3 class="font-semibold">{{ source.source }}</h3>
                <p v-if="source.grant_id" class="text-xs text-muted">Solicitud #{{ source.grant_id }}</p>
            </div>
            <div>
                <p>{{ scope(source) }}</p>
                <p class="text-xs text-muted">{{ source.starts_at ? dateTime(source.starts_at) + ' — ' : '' }}{{ dateTime(source.ends_at) }} · UTC</p>
            </div>
            <Permissions :operations :permissions="source.permissions" :open="!!search" label="Ver permisos" />
        </article>
    </section>
</template>
