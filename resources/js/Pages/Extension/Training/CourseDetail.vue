<script setup lang="ts">
import { computed, ref } from 'vue'
import { BookOpen, CalendarDays, UsersRound } from 'lucide-vue-next'
import TStatus from '../../../Design/TStatus.vue'
import { shortDate } from '../shared/types'
import { courseState, type Campaign } from './program'
import ProgressSummary from './ProgressSummary.vue'
import Tracking from './Tracking.vue'
import Learning from './Learning.vue'

const props = defineProps<{ course: Campaign; abilities: Record<string, boolean>; personal: boolean; today: string }>()
const own = computed(() => props.course.assignments.find(entry => entry.own))
const canTrack = computed(() => props.course.counts && !(props.personal && own.value))
const track = ref(Boolean(canTrack.value && !own.value))
const status = computed(() => courseState(props.course, props.today, track.value ? undefined : own.value))
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
            <TStatus :tone="status.tone">{{ status.label }}</TStatus>
            <span class="inline-flex items-center gap-2"><CalendarDays :size="16" aria-hidden="true" />Inicio {{ shortDate(course.starts_on) }}</span>
            <span>Fecha límite {{ shortDate(course.due_on) }}</span>
        </div>

        <div v-if="canTrack" role="group" aria-label="Contenido de la campaña" class="flex gap-5 border-b border-line sm:gap-7">
            <button v-for="tab in [
                { label: 'Seguimiento', icon: UsersRound, tracking: true },
                { label: 'Material y evaluación', icon: BookOpen, tracking: false },
            ]" :key="tab.label" type="button" :aria-pressed="track === tab.tracking"
                class="inline-flex min-h-11 items-center gap-2 border-b-2 pb-2 text-left text-sm font-semibold"
                :class="track === tab.tracking ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'"
                @click="track = tab.tracking">
                <component :is="tab.icon" :size="17" aria-hidden="true" class="hidden shrink-0 sm:block" />{{ tab.label }}
            </button>
        </div>
        <div v-if="canTrack && course.counts" v-show="track" class="grid min-w-0 gap-5">
            <ProgressSummary title="Avance de la campaña" :counts="course.counts" />
            <Tracking :course="course" :abilities="abilities" />
        </div>
        <Learning v-show="!track" :key="course.version" :course="course" :entry="own" :manage="abilities.material && !personal" />
    </div>
</template>
