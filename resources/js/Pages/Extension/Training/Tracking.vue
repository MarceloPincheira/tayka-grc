<script setup lang="ts">
import { computed, ref } from 'vue'
import { ChevronDown, Download, Search, UserPlus, X } from 'lucide-vue-next'
import Certificate from './Certificate.vue'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TStatus from '../../../Design/TStatus.vue'
import Command from '../shared/Command.vue'
import Input from '../shared/Input.vue'
import { assessment } from '../shared/rules'
import { shortDate } from '../shared/types'
import type { Campaign, Entry } from './program'
import { filterParticipants, progressLabel, type ParticipantStatus } from './tracking'

const props = defineProps<{ course: Campaign; abilities: Record<string, boolean> }>()
const manage = computed(() => props.abilities.assess || props.abilities.attendance)
const path = computed(() => '/capacitacion/' + props.course.id)
const assignment = (entry: Entry) => path.value + '/asignaciones/' + entry.id
const search = ref('')
const status = ref<ParticipantStatus>('all')
const entries = computed(() => filterParticipants(props.course.assignments, search.value, status.value))
const opened = ref(new Set<number>())

function resetFilters() {
    search.value = ''
    status.value = 'all'
}
</script>

<template>
    <section aria-labelledby="training-participants" class="ds-panel grid gap-4">
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="training-participants" class="ds-title">Participantes</h2>
                <span role="status" class="text-sm text-muted tabular-nums">
                    Mostrando {{ entries.length }} de {{ course.assignments.length }}
                </span>
            </div>
            <p v-if="manage && !course.started" class="ds-description">
                Podrás registrar asistencias y resultados a partir del {{ shortDate(course.starts_on) }}.
            </p>
            <p v-else-if="manage" class="ds-description">
                Abre la ficha de una persona para registrar asistencia, revisar resultados o descargar su certificado.
            </p>
            <p v-else class="ds-description">
                Abre la ficha de una persona para ver su avance y descargar su certificado cuando apruebe.
            </p>
        </div>

        <div v-if="abilities.roster && course.new_people" class="flex flex-wrap items-center justify-between gap-x-4 rounded-lg bg-selected px-4 py-1">
            <p class="flex items-center gap-2 py-2 font-medium">
                <UserPlus :size="18" aria-hidden="true" class="shrink-0 text-brand" />
                {{ course.new_people === 1
                    ? '1 persona de la nómina cumple los criterios y aún no está inscrita.'
                    : course.new_people + ' personas de la nómina cumplen los criterios y aún no están inscritas.' }}
            </p>
            <Command :target="path + '/nomina'" :version="course.version" submit="Incorporar a la campaña" />
        </div>

        <div v-if="course.assignments.length" class="grid min-w-0 items-end gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(12rem,0.65fr)_auto]">
            <TField v-model="search" type="search" label="Buscar participante" placeholder="Nombre o cargo">
                <template #icon><Search /></template>
            </TField>
            <label class="grid min-w-0 gap-1.5 text-sm font-medium">
                Estado
                <select v-model="status" class="ds-input w-full min-w-0 font-normal">
                    <option value="all">Todos</option>
                    <option value="pending">Pendientes de completar</option>
                    <option value="late">Fuera de plazo</option>
                    <option value="passed">Aprobados</option>
                </select>
            </label>
            <TButton variant="ghost" :disabled="!search && status === 'all'" @click="resetFilters">
                <template #icon><X /></template>
                Limpiar filtros
            </TButton>
        </div>

        <p v-if="!entries.length" class="rounded-lg bg-soft p-4 text-muted">
            {{ course.assignments.length ? 'No hay coincidencias. Prueba con otro nombre, cargo o estado.' : 'Aún no hay personas inscritas.' }}
        </p>
        <div v-else class="min-w-0 divide-y divide-line border-t border-line">
            <details
                v-for="entry in entries"
                :key="entry.id"
                class="group min-w-0"
                @toggle="opened.add(entry.id)"
            >
                <summary class="grid list-none grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2 rounded-lg px-2 py-3 hover:bg-soft group-open:bg-soft sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] [&::-webkit-details-marker]:hidden">
                    <span class="grid min-w-0 gap-1 wrap-anywhere">
                        <strong class="font-semibold">{{ entry.participant }}</strong>
                        <span class="text-xs text-muted">{{ entry.positions.join(' · ') || 'Sin cargo vigente' }}</span>
                    </span>
                    <span class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:grid sm:grid-cols-[7rem_minmax(0,1fr)] sm:justify-items-start">
                        <TStatus :tone="entry.passed_at ? 'success' : entry.overdue ? 'danger' : 'warning'">
                            {{ assessment(entry) }}
                        </TStatus>
                        <span class="text-sm text-muted">{{ progressLabel(course, entry) }}</span>
                    </span>
                    <ChevronDown aria-hidden="true" :size="18" class="col-start-2 row-span-2 row-start-1 text-brand group-open:rotate-180 sm:col-start-3 sm:row-span-1" />
                </summary>

                <div v-if="opened.has(entry.id)" class="grid min-w-0 gap-4 px-2 py-4">
                    <Certificate v-if="entry.passed_at && (entry.own || abilities.certificate)" :course-id="course.id" :entry="entry" />
                    <dl class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <dt class="ds-label">Lectura del material</dt>
                            <dd class="mt-1">{{ entry.read_at ? 'Confirmada el ' + shortDate(entry.read_at) : 'Sin confirmar · Opcional' }}</dd>
                        </div>
                        <div>
                            <dt class="ds-label">Asistencia</dt>
                            <dd class="mt-1">
                                <template v-if="entry.attended_at">
                                    Registrada el {{ shortDate(entry.attended_at) }}
                                    <a v-if="entry.attendance_format && (entry.own || abilities.file)" :href="assignment(entry) + '/asistencia'" class="mt-1 flex items-center gap-2 text-sm text-muted underline underline-offset-4 hover:text-brand">
                                        <Download :size="15" aria-hidden="true" class="shrink-0" /> Archivo de asistencia · {{ entry.attendance_format }}
                                    </a>
                                </template>
                                <template v-else>{{ course.attendance_required ? 'Pendiente de registro' : 'Opcional' }}</template>
                            </dd>
                        </div>
                        <div>
                            <dt class="ds-label">Evaluación</dt>
                            <dd v-if="course.minimum_score === null" class="mt-1">No se requiere</dd>
                            <dd v-else class="mt-1">
                                {{ course.quiz.length ? 'Cuestionario' : 'Externa' }} · Mínimo {{ course.minimum_score }}/100
                            </dd>
                        </div>
                    </dl>
                    <ul v-if="entry.attempts.length" aria-label="Intentos de evaluación" class="divide-y divide-line rounded-lg bg-soft px-3">
                        <li v-for="(attempt, index) in entry.attempts" :key="attempt.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span class="text-muted">
                                Intento {{ index + 1 }} · {{ shortDate(attempt.created_at) }} · Material v{{ attempt.material_version }} ·
                                <strong class="font-semibold text-ink tabular-nums">{{ attempt.score }}/100 · {{ attempt.passed ? 'Aprobado' : 'Insuficiente' }}</strong>
                            </span>
                            <a v-if="attempt.format && (entry.own || abilities.file)" :href="assignment(entry) + '/intentos/' + attempt.id" class="inline-flex items-center gap-2 text-sm text-muted underline underline-offset-4 hover:text-brand">
                                <Download :size="15" aria-hidden="true" /> Archivo del intento {{ index + 1 }} · {{ attempt.format }}
                                <span class="sr-only">de {{ entry.participant }}</span>
                            </a>
                        </li>
                    </ul>
                    <template v-if="manage && course.started">
                        <Command
                            v-if="abilities.attendance && !entry.attended_at"
                            :target="assignment(entry) + '/asistencia'"
                            :version="course.version"
                            submit="Registrar asistencia"
                            class="border-t border-line"
                        >
                            <Input label="Evidencia de asistencia" type="file" name="evidence" class="col-span-full" />
                        </Command>
                        <Command
                            v-if="abilities.assess && !entry.passed_at && course.minimum_score !== null && !course.quiz.length"
                            :target="assignment(entry) + '/intentos'"
                            :version="course.version"
                            submit="Registrar intento"
                            class="border-t border-line"
                        >
                            <h3 class="col-span-full font-bold">Resultado de la evaluación externa</h3>
                            <Input label="Puntaje obtenido" name="score" type="number" :min="0" :max="100" />
                            <Input label="Evidencia de evaluación" type="file" name="evidence" />
                        </Command>
                    </template>
                </div>
            </details>
        </div>
    </section>
</template>
