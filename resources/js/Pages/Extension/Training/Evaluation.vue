<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Download, Send } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TProgress from '../../../Design/TProgress.vue'
import { shortDate } from '../shared/types'
import { answered, completion, passedEvaluation, type Campaign, type Entry } from './program'

const props = defineProps<{ course: Campaign; entry: Entry; assignment: string }>()
const form = useForm({ version: props.course.version, answers: [] as number[] })
const count = computed(() => answered(form.answers))
const passed = computed(() => passedEvaluation(props.course, props.entry))

function submit() {
    if (form.processing || count.value !== props.course.quiz.length) return
    form.post(props.assignment + '/respuestas', { preserveState: 'errors', preserveScroll: 'errors' })
}
</script>

<template>
    <section id="mi-evaluacion" tabindex="-1" class="ds-panel grid scroll-mt-24 gap-4">
        <div>
            <h2 class="ds-title">Mi evaluación</h2>
            <p v-if="!course.started" class="ds-description">Disponible a partir del {{ shortDate(course.starts_on) }}.</p>
            <p v-else-if="passed" class="mt-1 font-semibold text-success">Evaluación aprobada</p>
            <p v-else-if="!entry.passed_at" class="ds-description">
                {{ course.quiz.length ? 'Elige una respuesta por pregunta.' : 'La evaluación se realiza fuera de Tayka GRC.' }}
                Necesitas al menos {{ course.minimum_score }} de 100 puntos para aprobar.
            </p>
        </div>
        <ol v-if="entry.attempts.length" aria-label="Resultados de evaluación" class="max-h-52 divide-y divide-line overflow-y-auto rounded-lg bg-soft px-4 text-sm">
            <li v-for="(attempt, index) in entry.attempts.slice().reverse()" :key="attempt.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                <div>
                    <strong :class="attempt.passed ? 'text-success' : 'text-warning'">{{ attempt.score }}/100 · {{ attempt.passed ? 'Aprobado' : 'Insuficiente' }}</strong>
                    <p class="mt-1 text-xs text-muted">Intento {{ entry.attempts.length - index }} · Material v{{ attempt.material_version }} · {{ shortDate(attempt.created_at) }}</p>
                </div>
                <a v-if="attempt.format" :href="assignment + '/intentos/' + attempt.id" class="inline-flex items-center gap-2 text-muted underline underline-offset-4 hover:text-brand">
                    <Download :size="16" aria-hidden="true" />Archivo del intento {{ entry.attempts.length - index }} · {{ attempt.format }}
                </a>
            </li>
        </ol>
        <form v-if="course.started && course.quiz.length && !passed && !entry.passed_at" class="grid min-w-0 gap-5" @submit.prevent="submit">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <p class="text-sm font-medium tabular-nums" role="status">{{ count }} de {{ course.quiz.length }} respondidas</p>
                <TProgress class="min-w-32 grow" label="Preguntas respondidas" :value="completion(count, course.quiz.length)" />
            </div>
            <fieldset v-for="(question, i) in course.quiz" :key="i" class="grid min-w-0 gap-2">
                <legend class="mb-2 font-semibold">{{ i + 1 }}. {{ question.prompt }}</legend>
                <label v-for="(option, j) in question.options" :key="j"
                    class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border px-3 py-2 text-sm focus-within:outline-2 focus-within:outline-brand"
                    :class="form.answers[i] === j ? 'border-brand bg-selected font-medium' : 'border-line hover:bg-soft'">
                    <input v-model="form.answers[i]" type="radio" required class="size-4 shrink-0 accent-brand"
                        :name="'answers[' + i + ']'" :value="j" :disabled="form.processing" />
                    {{ option }}
                </label>
            </fieldset>
            <p v-if="form.hasErrors" role="alert" class="text-sm text-danger">{{ Object.values(form.errors).join(' ') }}</p>
            <TButton type="submit" :disabled="count !== course.quiz.length" :loading="form.processing" class="sm:justify-self-start">
                <template #icon><Send /></template>Enviar respuestas
            </TButton>
        </form>
    </section>
</template>
