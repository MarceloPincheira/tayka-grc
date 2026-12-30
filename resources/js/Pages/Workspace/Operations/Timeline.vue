<script setup lang="ts">
import { states, type Event } from './types'
defineProps<{ events: Event[] }>()
</script>
<template>
    <details v-if="events.length">
        <summary class="cursor-pointer font-semibold text-brand">Historial ({{ events.length }})</summary>
        <ol class="mt-2 grid gap-3">
            <li v-for="(entry, i) in events" :key="i" class="border-l-2 border-brand pl-3 wrap-anywhere">
                <strong>{{ states[entry.kind] }} · {{ entry.author }}</strong>
                · {{ entry.date.slice(0, 16) }}
                <p>{{ entry.reason }} {{ entry.criterion }} {{ entry.result }}</p>
                <p v-if="entry.kind === 'escalation'">
                    {{ entry.escalate ? 'Escalado a #' + entry.recipient : 'Seguimiento sin escalar' }}
                </p>
                <template v-if="entry.causes">
                    <p v-for="(step, index) in entry.causes" :key="index">{{ step.question }} · {{ step.answer }}</p>
                    <p>{{ entry.confirmed ? 'Causa confirmada · ' + entry.confirmed : 'Hipótesis por confirmar' }}</p>
                </template>
                <p v-if="entry.next">Próxima revisión · {{ entry.next }}</p>
                <a v-if="entry.version" :href="'/evidencias/versiones/' + entry.version" class="text-brand underline">
                    Respaldo #{{ entry.version }}
                </a>
                <a v-if="entry.action" :href="'/acciones?id=' + entry.action" class="ml-3 text-brand underline">
                    Acción #{{ entry.action }}
                </a>
            </li>
        </ol>
    </details>
</template>
