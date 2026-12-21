<script setup lang="ts">
import { computed, ref } from 'vue'
import { findDestinations, type NavigationAccess } from '../../navigation'
import { Link, usePage } from '@inertiajs/vue3'
import { ArrowUpRight, SearchX } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import PageTitle from './Shared/PageTitle.vue'

const props = defineProps<{ q: string; results: {url: string; name: string; label: string; company: string | null}[] }>()
const page = usePage<{auth: NavigationAccess}>()
const destinations = computed(() => findDestinations(page.props.auth, props.q))
const type = ref('')
const company = ref('')
const types = computed(() => [...new Set(props.results.map(r => r.label))].sort())
const companies = computed(() => [...new Set(props.results.flatMap(r => r.company ? [r.company] : []))].sort())
const rows = computed(() => props.results.filter(row =>
    (!type.value || row.label === type.value) && (!company.value || row.company === company.value)
))
</script>

<template>
    <PageTitle title="Búsqueda" :description="'Resultados para «' + q + '»'" />
    <section v-if="destinations.length" aria-label="Ir a una sección" class="mb-4 flex flex-wrap items-center gap-3">
        <h2 class="text-sm font-semibold text-muted">Ir a</h2>
        <Link v-for="item in destinations" :key="item.href" :href="item.href"
            class="flex items-center gap-2 rounded-lg border border-line bg-white px-3 py-2 font-semibold text-brand hover:border-brand">
            <component :is="item.icon" :size="16" aria-hidden="true"/>
            <span v-if="item.area" class="font-normal text-muted">{{ item.area }} /</span> {{item.label}}
        </Link>
    </section>
    <section class="ds-panel">
        <div v-if="!results.length" class="grid justify-items-center gap-2 py-8 text-center">
            <SearchX aria-hidden="true" class="text-muted" />
            <h2 class="ds-title">{{ destinations.length ? 'Sin registros coincidentes' : 'Sin coincidencias' }}</h2>
            <p class="text-muted">Prueba con una parte del nombre en el buscador de arriba.</p>
        </div>
        <template v-else>
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <div class="mr-auto" role="status">
                    <h2 class="ds-title">{{ rows.length }} {{ rows.length === 1 ? 'resultado' : 'resultados' }}</h2>
                    <p v-if="results.length === 100" class="text-xs text-muted">Se muestran las primeras 100 coincidencias. Afina la búsqueda para ver otras.</p>
                </div>
                <label v-if="types.length > 1" class="grid w-full min-w-0 gap-1 text-xs font-medium sm:w-44">Tipo de registro
                    <select v-model="type" class="ds-input min-w-0 font-normal"><option value="">Todos</option><option v-for="name in types" :key="name">{{ name }}</option></select>
                </label>
                <label v-if="companies.length > 1" class="grid w-full min-w-0 gap-1 text-xs font-medium sm:w-56">Empresa
                    <select v-model="company" class="ds-input min-w-0 font-normal"><option value="">Todas</option><option v-for="name in companies" :key="name">{{ name }}</option></select>
                </label>
                <TButton v-if="company || type" size="sm" variant="ghost" @click="company = type = ''">Limpiar filtros</TButton>
            </div>
            <p v-if="!rows.length" class="py-4 text-muted">Ningún resultado coincide con ambos filtros.</p>
            <Link v-for="(row,i) in rows" :key="i" :href="row.url"
                class="group grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 border-t border-line px-2 py-3 wrap-anywhere hover:bg-soft sm:grid-cols-[7rem_minmax(0,1fr)_minmax(8rem,28%)_auto]">
                <span class="text-xs font-medium text-muted">{{ row.label }}</span>
                <strong class="text-brand group-hover:underline">{{ row.name }}</strong>
                <span class="text-muted">{{ row.company }}</span>
                <ArrowUpRight class="max-sm:col-start-2 max-sm:row-span-3 max-sm:row-start-1 text-brand" :size="17" aria-hidden="true"/>
            </Link>
        </template>
    </section>
</template>
