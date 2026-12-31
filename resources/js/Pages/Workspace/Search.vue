<script setup lang="ts">
import SavedEvidenceSearches from './Shared/SavedEvidenceSearches.vue'
import { personal } from './Shared/space'
import History from './Shared/History.vue'
import { computed, ref, onMounted } from 'vue'
import { findDestinations, type NavigationAccess } from '../../navigation'
import { Link, router, usePage } from '@inertiajs/vue3'
import { ArrowUpRight, SearchX } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import PageTitle from './Shared/PageTitle.vue'
import Pager from './Shared/Pager.vue'
import { SearchSnippet, type SearchResult } from './Shared/SearchSnippet'
import type { Pagination } from './types'

const props = defineProps<{
    q: string
    results: (SearchResult & { ref: string })[]
    filters: { type: string | null; company: number | null }
    types: { value: string; label: string }[]
    companies: { id: number; name: string }[]
    pagination: Omit<Pagination<unknown>, 'data'> & { total: number }
}>()
const page = usePage<{auth: NavigationAccess}>()
const corporateName = computed(() => page.props.auth.corporateName)
const destinations = computed(() => findDestinations(page.props.auth, props.q))
const filtered = computed(() => !!(props.filters.company || props.filters.type))
const loading = ref(false)
const favorites=ref<string[]>([])
const message=ref('')
async function record(ref?:string, favorite?:boolean){
    try {
        const data=ref ? await personal('/registro',{ref,favorite}) : await personal()
        favorites.value=data.records.filter(row=>row.favorite).map(row=>row.ref)
        message.value=''
    }catch{ message.value='No fue posible actualizar los accesos personales.' }
}
onMounted(()=>record())

function apply(type: string | null, company: number | null) {
    loading.value = true
    router.get('/buscar', { q: props.q, ...(type && { type }), ...(company && { company }) }, {
        preserveState: true, preserveScroll: true,
        onFinish: () => { loading.value = false },
    })
}
</script>

<template>
    <PageTitle title="Búsqueda" :description="[corporateName, 'Resultados para «' + q + '»'].filter(Boolean).join(' · ')" />
    <SavedEvidenceSearches :q :company="filters.company" />
    <section v-if="destinations.length" aria-label="Ir a una sección" class="mb-4 flex flex-wrap items-center gap-3">
        <h2 class="text-sm font-semibold text-muted">Ir a</h2>
        <Link v-for="item in destinations" :key="item.href" :href="item.href"
            class="flex min-w-0 flex-wrap items-center gap-x-2 rounded-lg border border-line bg-white px-3 py-2 font-semibold wrap-anywhere text-brand hover:border-brand">
            <component :is="item.icon" :size="16" aria-hidden="true"/>
            <span v-if="item.area" class="font-normal text-muted">{{ item.area }} /</span> {{item.label}}
        </Link>
    </section>
    <p v-if="destinations.length && !pagination.total && !filtered" class="text-muted" role="status">
        Solo se encontraron secciones. Elige una para abrirla.
    </p>
    <section v-else class="ds-panel" :aria-busy="loading">
        <div v-if="pagination.total || filtered" class="mb-4 flex flex-wrap items-center gap-3">
            <div class="mr-auto" role="status">
                <h2 class="ds-title">{{ pagination.total }} {{ pagination.total === 1 ? 'resultado' : 'resultados' }}</h2>
                <p v-if="loading" class="text-xs text-muted">Actualizando resultados…</p>
                <p v-else-if="pagination.total > results.length && results.length" class="text-xs text-muted">
                    {{ results.length }} en esta página · Página {{ pagination.current_page }}
                </p>
            </div>
            <label v-if="types.length > 1 || filters.type" class="grid w-full min-w-0 gap-1 text-xs font-medium sm:w-44">Tipo de registro
                <select :value="filters.type ?? ''" :disabled="loading" class="ds-input min-w-0 font-normal"
                    @change="apply(($event.target as HTMLSelectElement).value, filters.company)">
                    <option value="">Todos</option>
                    <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
            </label>
            <label v-if="(!corporateName && companies.length > 1) || filters.company" class="grid w-full min-w-0 gap-1 text-xs font-medium sm:w-56">Empresa
                <select :value="filters.company ?? ''" :disabled="loading" class="ds-input min-w-0 font-normal"
                    @change="apply(filters.type, Number(($event.target as HTMLSelectElement).value))">
                    <option value="">Todas</option>
                    <option v-if="filters.company && !companies.some(c => c.id === filters.company)" :value="filters.company" disabled>Sin resultados para esta empresa</option>
                    <option v-for="company in companies" :key="company.id" :value="company.id">{{ company.name }}</option>
                </select>
            </label>
            <TButton v-if="filtered" :disabled="loading" size="sm" variant="ghost" @click="apply(null, null)">Limpiar filtros</TButton>
        </div>
        <div v-if="!results.length" class="grid justify-items-center gap-2 py-8 text-center">
            <SearchX aria-hidden="true" class="text-muted" />
            <h2 class="ds-title">{{ pagination.total ? 'No hay resultados en esta página' : destinations.length ? 'Sin registros coincidentes' : 'Sin coincidencias' }}</h2>
            <p v-if="!pagination.total" class="text-muted">{{ filtered ? 'Cambia o limpia los filtros para ampliar la búsqueda.' : 'Prueba con parte del nombre, un código o palabras del documento.' }}</p>
        </div>
        <p role="status">{{message}}</p>
        <article v-for="row in results" :key="row.ref" class="border-t border-line pb-2">
        <Link :href="row.url" @click="record(row.ref)"
                class="group grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 px-2 py-3 wrap-anywhere hover:bg-soft sm:grid-cols-[7rem_minmax(0,1fr)_minmax(8rem,28%)_auto]">
            <span class="text-xs font-medium text-muted">{{ row.label }}<span v-if="row.status" class="sm:block"><span class="sm:hidden"> · </span>{{ row.status }}</span></span>
            <strong class="text-brand group-hover:underline">{{ row.name }}</strong>
            <span class="text-muted">{{ row.company }}</span>
            <ArrowUpRight class="max-sm:col-start-2 max-sm:row-span-3 max-sm:row-start-1 text-brand" :size="17" aria-hidden="true"/>
            <SearchSnippet :unit="row.unit" :page="row.page" :period="row.period" :method="row.method" :control="row.control" :snippet="row.snippet" :semantic="row.semantic" class="col-span-2 sm:col-start-2" />
        </Link>
        <div class="flex flex-wrap gap-4 px-2 text-xs">
            <button type="button" class="font-semibold text-brand" :aria-pressed="favorites.includes(row.ref)" @click="record(row.ref,!favorites.includes(row.ref))">
                {{favorites.includes(row.ref)?'Quitar de favoritos':'Añadir a favoritos'}}
            </button>
            <History v-if="!row.ref.startsWith('documents:') && !row.ref.startsWith('evidence_files:')" :reference="row.ref"/>
        </div>
        </article>
        <Pager :page="{ ...pagination, data: results }" />
    </section>
</template>
