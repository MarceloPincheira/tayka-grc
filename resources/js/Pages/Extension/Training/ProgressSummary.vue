<script setup lang="ts">
import { CalendarClock, Hourglass, UserCheck } from 'lucide-vue-next'
import TProgress from '../../../Design/TProgress.vue'
import type { Counts } from '../shared/training'
import { completion } from './program'

defineProps<{ title: string; counts: Counts }>()
</script>

<template>
    <section class="ds-panel">
        <div class="grid items-center gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-8">
            <div>
                <h2 class="ds-title">{{ title }}</h2>
                <p class="mt-1 mb-2 text-sm text-muted">
                    <strong class="text-ink tabular-nums">{{ counts.passed }} de {{ counts.invited }}</strong> inscripciones aprobadas
                </p>
                <TProgress :label="title" :value="completion(counts.passed, counts.invited)" />
            </div>
            <dl class="grid grid-cols-3 gap-2 border-t border-line pt-4 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-6">
                <div v-for="metric in [
                    { label: 'Con asistencia', icon: UserCheck, count: counts.attended, color: 'text-brand' },
                    { label: 'Pendientes', icon: Hourglass, count: counts.pending, color: 'text-muted' },
                    { label: 'Fuera de plazo', icon: CalendarClock, count: counts.overdue, color: counts.overdue ? 'text-danger' : 'text-muted' },
                ]" :key="metric.label" class="flex flex-col-reverse justify-end gap-1">
                    <dt class="text-xs font-medium text-muted sm:text-sm">{{ metric.label }}</dt>
                    <dd class="flex items-center gap-2 text-xl font-bold tabular-nums sm:text-2xl">
                        <component :is="metric.icon" :class="metric.color" :size="18" aria-hidden="true" />{{ metric.count }}
                    </dd>
                </div>
            </dl>
        </div>
        <slot />
    </section>
</template>
