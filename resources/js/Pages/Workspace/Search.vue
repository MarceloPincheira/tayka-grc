<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight } from 'lucide-vue-next'
import PageTitle from './PageTitle.vue'
defineProps<{ q:string; results:{url:string;name:string;label:string}[] }>()
</script>
<template>
<PageTitle title="Búsqueda" :description="'Resultados para «'+q+'»'" />
<div class="ds-panel divide-y divide-line">
    <p v-if="!results.length" class="py-6 text-muted">Sin coincidencias. Prueba con otro nombre.</p>
    <Link class="flex items-center gap-4 py-4 hover:text-brand" v-for="(row,i) in results" :key="i" :href="row.url">
        <span class="w-24 shrink-0 text-xs text-muted">{{ row.label }}</span><strong class="min-w-0 wrap-anywhere">{{ row.name }}</strong><ArrowUpRight class="ml-auto shrink-0" :size="18"/>
    </Link>
</div>
</template>
