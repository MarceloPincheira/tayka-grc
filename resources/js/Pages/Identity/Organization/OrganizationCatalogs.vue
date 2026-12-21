<script setup lang="ts">
import { computed, ref, shallowRef } from 'vue'
import { BriefcaseBusiness, ListChecks, Network, Pencil, Plus, Search } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import CatalogEditor from './CatalogEditor.vue'
import { catalogs, filterCatalog, searchAfterRename, type Catalog, type CatalogEntry, type Directory } from './organization'

const props = defineProps<{ data: Directory, kind: Catalog }>()
const emit = defineEmits<{ select: [value: Catalog] }>()
const icons = { areas: Network, positions: BriefcaseBusiness, functions: ListChecks }
const query = ref('')
const editor = shallowRef<{ entry?: CatalogEntry }>()
const meta = computed(() => catalogs[props.kind])
const entries = computed(() => filterCatalog(props.data.catalogs[props.kind], query.value))
function preserveSearch(id: number) {
    const saved = props.data.catalogs[props.kind].find(item => item.id === id)
    if (saved) query.value = searchAfterRename(query.value, saved.name, saved.description ?? '')
}
const usage = computed(() => {
    const counts = new Map<number, number>()
    for (const assignment of props.data.assignments) {
        const id = assignment[meta.value.key]
        counts.set(id, (counts.get(id) ?? 0) + 1)
    }
    return counts
})
</script>

<template>
    <section class="ds-panel grid min-w-0 gap-5" aria-label="Catálogos del grupo">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Catálogos del grupo</h2>
            <TButton aria-haspopup="dialog" @click="editor = {}"><template #icon><Plus /></template>{{ meta.create }}</TButton>
        </header>
        <div class="flex min-w-0 flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap gap-1 rounded-xl bg-soft p-1" role="group" aria-label="Tipo de catálogo">
                <button v-for="(item, key) in catalogs" :key="key" type="button" :aria-pressed="kind === key"
                    class="flex min-h-10 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold sm:px-3"
                    :class="kind === key ? 'bg-white text-brand shadow-sm' : 'text-muted hover:text-ink'"
                    @click="query = ''; emit('select', key)">
                    <component :is="icons[key]" :size="16" aria-hidden="true" class="hidden sm:block" />
                    {{ item.label }}
                    <span aria-hidden="true" class="text-xs tabular-nums">{{ data.catalogs[key].length }}</span>
                </button>
            </div>
            <div class="w-full sm:w-80">
                <TField v-model="query" type="search" label="Buscar por nombre o descripción" :placeholder="'Buscar en ' + meta.label.toLowerCase()">
                    <template #icon><Search /></template>
                </TField>
            </div>
        </div>
        <div v-if="!entries.length" class="grid justify-items-center gap-2 rounded-xl border border-dashed border-line px-4 py-8 text-center text-muted" role="status">
            <component :is="icons[kind]" :size="26" aria-hidden="true" />
            <p>{{ query.trim() ? 'No hay coincidencias.' : 'Aún no hay ' + meta.label.toLowerCase() + ' en el catálogo.' }}</p>
            <TButton v-if="query" variant="ghost" @click="query = ''">Limpiar búsqueda</TButton>
        </div>
        <div v-else class="min-w-0">
            <div aria-hidden="true" class="hidden grid-cols-[1fr_2fr_7rem_6rem] gap-4 rounded-lg bg-soft px-4 py-3 text-xs font-semibold text-muted lg:grid">
                <span>Nombre</span><span>Descripción</span><span>Asignaciones</span><span class="text-right">Acciones</span>
            </div>
            <ul :aria-label="meta.label" class="divide-y divide-line">
                <li v-for="item in entries" :key="item.id" class="grid min-w-0 grid-cols-[1fr_auto] items-start gap-x-4 gap-y-2 py-4 wrap-anywhere lg:grid-cols-[1fr_2fr_7rem_6rem] lg:items-center lg:px-4">
                    <strong class="min-w-0 self-center font-semibold">{{ item.name }}</strong>
                    <div class="col-span-full min-w-0 lg:col-span-1">
                        <details v-if="item.description && item.description.length > 220">
                            <summary class="cursor-pointer font-medium text-brand">Ver descripción</summary>
                            <p class="mt-2 whitespace-pre-line text-muted">{{ item.description }}</p>
                        </details>
                        <p v-else class="whitespace-pre-line text-muted">{{ item.description || 'Sin descripción' }}</p>
                    </div>
                    <span class="text-sm tabular-nums text-muted"><span class="lg:sr-only">Asignaciones · </span>{{ usage.get(item.id) ?? 0 }}</span>
                    <TButton variant="secondary" size="sm" aria-haspopup="dialog" :aria-label="'Editar ' + item.name"
                        class="col-start-2 row-start-1 justify-self-end lg:col-auto lg:row-auto" @click="editor = { entry: item }">
                        <template #icon><Pencil /></template>Editar
                    </TButton>
                </li>
            </ul>
        </div>
        <CatalogEditor v-if="editor" :kind :entry="editor.entry" @saved="preserveSearch" @close="editor = undefined" />
    </section>
</template>
