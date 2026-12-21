<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import type { Pagination } from '../types'
defineProps<{ page: Pagination<unknown> }>()
</script>
<template>
<nav v-if="page.prev_page_url || page.next_page_url" aria-label="Paginación" class="flex items-center justify-between gap-4 pt-5 text-sm font-medium">
    <Link v-if="page.prev_page_url" :href="page.prev_page_url" class="text-brand">Anterior</Link>
    <span class="text-muted">Página {{ page.current_page }}</span>
    <Link v-if="page.next_page_url" :href="page.next_page_url" class="text-brand">Siguiente</Link>
</nav>
</template>
