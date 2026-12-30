<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { role, shortDate, type Action, type Item } from './types'
defineProps<{ items: Action[]; positions: Item[] }>()
</script>
<template>
    <ul class="grid gap-2">
        <li v-for="entry in items" :key="entry.id">
            <Link class="font-medium text-brand hover:underline" :href="'/acciones?id=' + entry.id">
                {{ entry.name }} · {{ entry.progress }} %
            </Link>
            <p class="text-sm text-muted">
                {{ entry.owner_position_id ? role(positions, entry.owner_position_id) : 'Cargo pendiente' }} · Plazo
                {{ shortDate(entry.due_on) }}
            </p>
        </li>
    </ul>
</template>
