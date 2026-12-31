<script setup lang="ts">
import { computed, ref, shallowRef } from 'vue'
import { BriefcaseBusiness, ListChecks, Network, Pencil, Plus, Search } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import { useTableSort } from '../../../Design/tableSort'
import CatalogEditor from './CatalogEditor.vue'
import { catalogs, filterCatalog, searchAfterRename, type Catalog, type CatalogEntry, type Directory } from './organization'
import { positionProfiles, searchPositions } from './positionFunctions'

const props = defineProps<{ data: Directory, kind: Catalog }>()
const emit = defineEmits<{ select: [value: Catalog] }>()
const icons = { areas: Network, positions: BriefcaseBusiness }
const current = computed(() => props.kind === 'functions' ? 'positions' : props.kind)
const query = ref('')
const functionSearch = ref('')
const editor = shallowRef<{ kind: Catalog, entry?: CatalogEntry }>()
const meta = computed(() => catalogs[current.value])
const profiles = computed(() => positionProfiles(props.data.catalogs.positions, props.data.catalogs.functions,
    props.data.positionFunctions, props.data.assignments))
const entries = computed(() => current.value === 'positions'
    ? searchPositions(profiles.value, query.value).map(profile => ({ item: profile.position, profile }))
    : filterCatalog(props.data.catalogs.areas, query.value).map(item => ({ item, profile: null })))
const available = computed(() => filterCatalog(props.data.catalogs.functions, functionSearch.value))
const functionUsage = computed(() => {
    const counts = new Map<number, number>()
    for (const { function_id } of props.data.positionFunctions) counts.set(function_id, (counts.get(function_id) ?? 0) + 1)
    return counts
})
function preserveSearch(id: number) {
    if (editor.value?.kind === 'functions') {
        const saved = props.data.catalogs.functions.find(item => item.id === id)
        if (saved) functionSearch.value = searchAfterRename(functionSearch.value, saved.name, saved.description ?? '')
    } else if (!entries.value.some(({ item }) => item.id === id)) {
        query.value = ''
    }
}
const usage = computed(() => {
    const counts = new Map<number, number>()
    for (const assignment of props.data.assignments) {
        const id = assignment[meta.value.key]
        counts.set(id, (counts.get(id) ?? 0) + 1)
    }
    return counts
})
const order = useTableSort<(typeof entries.value)[number]>(() => entries.value, {
    name: ({ item }) => item.name,
    description: ({ item, profile }) => [
        item.description, item.duties, profile?.defined.map(f => f.name).join(' · '), profile?.assigned.map(f => f.name).join(' · '),
    ].filter(Boolean).join(' · '),
    assignments: ({ item }) => usage.value.get(item.id) ?? 0,
    actions: ({ item }) => 'Editar ' + item.name,
})
</script>

<template>
    <section class="ds-panel grid min-w-0 gap-5" aria-label="Catálogos de la organización">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Catálogos de la organización</h2>
            <TButton aria-haspopup="dialog" @click="editor = { kind: current }"><template #icon><Plus /></template>{{ meta.create }}</TButton>
        </header>
        <div class="flex min-w-0 flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap gap-1 rounded-xl bg-soft p-1" role="group" aria-label="Tipo de catálogo">
                <button v-for="(icon, key) in icons" :key="key" type="button" :aria-pressed="current === key"
                    class="flex min-h-10 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold sm:px-3"
                    :class="current === key ? 'bg-white text-brand shadow-sm' : 'text-muted hover:text-ink'"
                    @click="query = ''; emit('select', key)">
                    <component :is="icon" :size="16" aria-hidden="true" class="hidden sm:block" />
                    {{ catalogs[key].label }}
                    <span aria-hidden="true" class="text-xs tabular-nums">{{ data.catalogs[key].length }}</span>
                </button>
            </div>
            <div class="w-full sm:w-80">
                <TField v-model="query" type="search" :label="current === 'positions' ? 'Buscar cargo o función' : 'Buscar por nombre o descripción'" :placeholder="'Buscar en ' + meta.label.toLowerCase()">
                    <template #icon><Search /></template>
                </TField>
            </div>
        </div>
        <p v-if="current === 'positions'" class="text-sm text-muted">Escribe o pega las funciones de cada puesto. En Asignaciones eliges quién ocupa el cargo y durante qué período.</p>
        <div v-if="!entries.length" class="grid justify-items-center gap-2 rounded-xl border border-dashed border-line px-4 py-8 text-center text-muted" role="status">
            <component :is="icons[current]" :size="26" aria-hidden="true" />
            <p>{{ query.trim() ? 'No hay coincidencias.' : 'Aún no hay ' + meta.label.toLowerCase() + ' en el catálogo.' }}</p>
            <TButton v-if="query" variant="ghost" @click="query = ''">Limpiar búsqueda</TButton>
        </div>
        <div v-else class="min-w-0">
            <div class="flex flex-wrap gap-x-4 gap-y-1 rounded-lg bg-soft px-4 py-2 text-xs font-semibold text-muted lg:grid lg:grid-cols-[1fr_2fr_7rem_6rem]">
                <TSortHeader as="div" :order column="name" label="Nombre" />
                <TSortHeader as="div" :order column="description" :label="current === 'positions' ? 'Descripción y funciones' : 'Descripción'" />
                <TSortHeader as="div" :order column="assignments" label="Asignaciones" />
                <TSortHeader as="div" :order column="actions" label="Acciones" class="lg:justify-self-end" />
            </div>
            <ul :aria-label="meta.label" class="divide-y divide-line">
                <li v-for="{ item, profile } in order.rows.value" :key="item.id" class="grid min-w-0 grid-cols-[1fr_auto] items-start gap-x-4 gap-y-2 py-4 wrap-anywhere lg:grid-cols-[1fr_2fr_7rem_6rem] lg:items-center lg:px-4">
                    <strong class="min-w-0 self-center font-semibold">{{ item.name }}</strong>
                    <div class="col-span-full grid min-w-0 gap-1.5 lg:col-span-1">
                        <details v-if="item.description && item.description.length > 220">
                            <summary class="cursor-pointer font-medium text-brand">Ver descripción</summary>
                            <p class="mt-2 whitespace-pre-line text-muted">{{ item.description }}</p>
                        </details>
                        <p v-else-if="item.description || !profile" class="whitespace-pre-line text-muted">{{ item.description || 'Sin descripción' }}</p>
                        <template v-if="profile">
                            <details v-if="item.duties && (item.duties.length > 220 || item.duties.split('\n').length > 5)">
                                <summary class="cursor-pointer font-medium text-brand">Ver funciones del cargo</summary>
                                <p class="mt-2 whitespace-pre-wrap">{{ item.duties }}</p>
                            </details>
                            <p v-else-if="item.duties" class="whitespace-pre-wrap">{{ item.duties }}</p>
                            <p v-else-if="!profile.defined.length" class="text-sm text-muted">Sin funciones definidas</p>
                            <p v-if="profile.defined.length" class="text-sm">
                                <span class="font-semibold">Actividades del SGSI · </span>{{ profile.defined.map(f => f.name).join(' · ') }}
                            </p>
                            <p v-if="profile.assigned.length" class="text-sm text-muted">Solo en asignaciones · {{ profile.assigned.map(f => f.name).join(' · ') }}</p>
                        </template>
                    </div>
                    <span class="text-sm tabular-nums text-muted"><span class="lg:sr-only">Asignaciones · </span>{{ usage.get(item.id) ?? 0 }}</span>
                    <TButton variant="secondary" size="sm" aria-haspopup="dialog" :aria-label="'Editar ' + item.name"
                        class="col-start-2 row-start-1 justify-self-end lg:col-auto lg:row-auto" @click="editor = { kind: current, entry: item }">
                        <template #icon><Pencil /></template>Editar
                    </TButton>
                </li>
            </ul>
        </div>
        <details v-if="current === 'positions'" :open="kind === 'functions'" class="min-w-0 border-t border-line pt-4">
            <summary class="cursor-pointer font-semibold text-brand">Funciones disponibles ({{ data.catalogs.functions.length }})</summary>
            <div class="mt-4 grid gap-4">
                <p class="text-sm text-muted">Puedes usar una función en varios cargos. Si editas su nombre o descripción, el cambio se verá en todos los registros que la usen.</p>
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <TField label="Buscar función" type="search" v-model="functionSearch" placeholder="Nombre o descripción">
                        <template #icon><Search /></template>
                    </TField>
                    <TButton variant="secondary" aria-haspopup="dialog" @click="editor={kind:'functions'}"><template #icon><ListChecks/></template>Nueva función</TButton>
                </div>
                <ul v-if="available.length" class="divide-y divide-line" aria-label="Funciones disponibles">
                    <li v-for="item in available" :key="item.id" class="flex flex-wrap items-start justify-between gap-3 py-3">
                        <div class="min-w-0 flex-1 basis-52 wrap-anywhere">
                            <strong>{{ item.name }}</strong>
                            <span class="ml-2 text-xs text-muted">Cargos vinculados · {{ functionUsage.get(item.id) ?? 0 }}</span>
                            <p v-if="item.description" class="mt-1 whitespace-pre-line text-muted">{{ item.description }}</p>
                        </div>
                        <TButton size="sm" variant="secondary" :aria-label="'Editar '+item.name" aria-haspopup="dialog"
                            @click="editor={kind:'functions', entry:item}"><template #icon><Pencil/></template>Editar</TButton>
                    </li>
                </ul>
                <p v-else role="status" class="text-muted">{{ functionSearch ? 'No hay coincidencias.' : 'Aún no hay funciones disponibles.' }}</p>
            </div>
        </details>
        <CatalogEditor v-if="editor" :data :kind="editor.kind" :entry="editor.entry" @saved="preserveSearch" @close="editor = undefined" />
    </section>
</template>
