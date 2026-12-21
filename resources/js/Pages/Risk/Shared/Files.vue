<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { Paperclip } from 'lucide-vue-next'
defineProps<{ versions?: number[] }>()
const page = usePage<{ files: Record<number, string> }>()
</script>
<template>
    <div class="flex flex-wrap items-center gap-2">
        <Paperclip :size="14" aria-hidden="true" /><span class="text-xs font-semibold text-muted">Evidencias</span>
        <span v-if="!versions?.length" class="text-xs text-muted">Sin versiones vinculadas</span>
        <template v-for="id in versions" :key="id">
            <a v-if="page.props.files[id]" class="text-sm font-medium text-brand underline" :href="'/evidencias/versiones/' + id">
                {{ page.props.files[id] }} · #{{ id }}
            </a>
            <span v-else class="text-xs text-muted">Versión #{{ id }} · acceso restringido</span>
        </template>
    </div>
</template>
