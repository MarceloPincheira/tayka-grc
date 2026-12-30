<script setup lang="ts">
import type { Counts } from './training'
defineProps<{ counts: Counts }>()
const labels = {
    invited: 'Convocados',
    attended: 'Asistentes',
    passed: 'Aprobados',
    pending: 'Pendientes',
    overdue: 'Vencidos',
}
</script>
<template>
    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        <div v-for="(label, key) in labels" :key="key" class="rounded-lg bg-soft p-3">
            <dt class="text-sm text-muted">{{ label }}</dt>
            <dd class="text-xl font-bold tabular-nums" :class="key === 'overdue' && counts[key] ? 'text-danger' : ''">
                {{ counts[key] }}
            </dd>
        </div>
    </dl>
</template>
