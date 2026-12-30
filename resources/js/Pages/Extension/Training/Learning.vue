<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { CheckCircle2, ArrowDown, Download } from 'lucide-vue-next'
import Certificate from './Certificate.vue'
import TButton from '../../../Design/TButton.vue'
import Command from '../shared/Command.vue'
import { shortDate } from '../shared/types'
import { learningTask, type Campaign, type Entry } from './program'
import CourseMaterial from './CourseMaterial.vue'
import CourseForm from './CourseForm.vue'
import Evaluation from './Evaluation.vue'

const props = defineProps<{ course: Campaign; entry?: Entry; manage: boolean }>()
const path = computed(() => '/capacitacion/' + props.course.id)
const assignment = computed(() => path.value + '/asignaciones/' + props.entry?.id)
const task = computed(() => props.entry && learningTask(props.course, props.entry))
const reading = useForm({ version: props.course.version })
const prompts = {
    upcoming: 'Puedes estudiar el material desde ahora. El curso comienza el ' + shortDate(props.course.starts_on) + '.',
    quiz: 'Revisa el material y luego responde el cuestionario.',
    retry: 'Puedes repasar el material y volver a intentarlo.',
    attendance: 'El responsable debe registrar tu asistencia para emitir el certificado.',
    external: 'El responsable debe registrar el resultado de tu evaluación externa.',
    pending: 'Tu acreditación está pendiente. Consulta al responsable del curso.',
}
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <Certificate v-if="entry?.passed_at" :course-id="course.id" :entry="entry" />
        <section v-else-if="entry && task && task !== 'certificate'" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-selected p-4 sm:px-6">
            <div>
                <h2 class="ds-title">Tu siguiente paso</h2>
                <p class="mt-1 text-sm">{{ prompts[task] }}</p>
            </div>
            <a v-if="task === 'quiz' || task === 'retry'" class="inline-flex items-center gap-2 py-2 text-sm font-semibold text-brand hover:underline" href="#mi-evaluacion">
                {{ task === 'quiz' ? 'Responder cuestionario' : 'Volver a intentarlo' }}<ArrowDown :size="16" aria-hidden="true" />
            </a>
        </section>

        <section class="ds-panel grid gap-4">
            <div>
                <h2 class="ds-title">Objetivo del curso</h2>
                <p class="mt-1 whitespace-pre-line">{{ course.objective }}</p>
            </div>
            <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted">
                <span>Asistencia {{ course.attendance_required ? 'obligatoria' : 'opcional' }}</span>
                <span v-if="course.minimum_score === null">Sin evaluación</span>
                <span v-else>{{ course.quiz.length ? 'Cuestionario en línea' : 'Evaluación externa' }} · Mínimo {{ course.minimum_score }}/100</span>
            </div>
            <h2 class="ds-title border-t border-line pt-4">Material de estudio</h2>
            <CourseMaterial :material="course.materials[0]" :course-id="course.id" />
            <div v-if="entry" class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <p v-if="entry.read_at" class="inline-flex items-center gap-2 font-medium text-success" role="status">
                    <CheckCircle2 :size="17" aria-hidden="true" />Lectura confirmada el {{ shortDate(entry.read_at) }}
                </p>
                <template v-else>
                    <p class="text-muted">Confirmar la lectura es opcional. No influye en la aprobación.</p>
                    <TButton variant="secondary" :loading="reading.processing"
                        @click="reading.post(assignment + '/lectura', { preserveState: true, preserveScroll: true })">
                        Confirmar lectura
                    </TButton>
                    <p v-if="reading.hasErrors" role="alert" class="text-danger">{{ Object.values(reading.errors).join(' ') }}</p>
                </template>
            </div>
            <a v-if="entry?.attended_at && entry.attendance_format" :href="assignment + '/asistencia'" class="inline-flex items-center gap-2 text-sm text-muted underline underline-offset-4 hover:text-brand">
                <Download :size="16" aria-hidden="true" />Archivo de asistencia · {{ entry.attendance_format }} · {{ shortDate(entry.attended_at) }}
            </a>
            <p v-else-if="entry && course.attendance_required && task !== 'attendance'" class="text-sm text-muted">El responsable aún debe registrar tu asistencia.</p>
        </section>

        <Evaluation v-if="entry && (course.minimum_score !== null || entry.attempts.length)" :course="course" :entry="entry" :assignment="assignment" />
        <section v-else-if="!entry && course.quiz.length" class="ds-panel">
            <h2 class="ds-title">Cuestionario</h2>
            <p class="ds-description">Vista de las preguntas que recibirán los participantes.</p>
            <ol class="mt-3 grid list-decimal gap-4 pl-5">
                <li v-for="(q, index) in course.quiz" :key="index">
                    <strong>{{ q.prompt }}</strong>
                    <ul class="mt-1 list-disc pl-5 text-sm text-muted"><li v-for="option in q.options" :key="option">{{ option }}</li></ul>
                </li>
            </ol>
        </section>
        <details v-if="manage" class="ds-panel">
            <summary class="cursor-pointer font-semibold text-brand">Actualizar material</summary>
            <Command :target="path + '/material'" :version="course.version" submit="Publicar nueva versión">
                <CourseForm :current="course.materials[0]" :campaign="course.id" :minimum="course.minimum_score" :question-count="course.quiz.length" />
            </Command>
        </details>
        <details v-if="course.materials.length > 1" class="ds-panel">
            <summary class="cursor-pointer font-semibold text-brand">Versiones anteriores ({{ course.materials.length - 1 }})</summary>
            <details v-for="material in course.materials.slice(1)" :key="material.version" class="mt-3 border-t border-line pt-3">
                <summary class="mb-2 cursor-pointer font-medium">Versión {{ material.version }} · {{ shortDate(material.created_at) }}</summary>
                <CourseMaterial :material="material" :course-id="course.id" />
            </details>
        </details>
    </div>
</template>
