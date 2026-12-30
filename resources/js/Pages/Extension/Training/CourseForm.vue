<script setup lang="ts">
import { ref, watch } from 'vue'
import { BookOpen, ListChecks } from 'lucide-vue-next'
import QuizEditor from './QuizEditor.vue'
import type { Material } from '../shared/training'
import { emptyContent, type Content } from './creation'

const props = defineProps<{ current?: Material; campaign?: number; minimum?: number | null; questionCount?: number }>()
const content = defineModel<Content>({ default: emptyContent })
if (props.current) {
    content.value.material = props.current.material
    content.value.video_url = props.current.video_url ?? ''
}
const suggestedScore = ref(false)
watch(() => content.value.quiz.length, (count, previous) => {
    if (props.current) return
    if (count && !previous && content.value.minimum_score === '') {
        content.value.minimum_score = 80
        suggestedScore.value = true
    } else if (!count && suggestedScore.value) {
        content.value.minimum_score = ''
        suggestedScore.value = false
    }
})
</script>

<template>
    <section class="col-span-full grid min-w-0 gap-4 sm:grid-cols-2">
        <component :is="current ? 'h3' : 'h2'" class="ds-title col-span-full flex items-center gap-2">
            <BookOpen aria-hidden="true" :size="19" /> Material de estudio
        </component>
        <label class="col-span-full grid min-w-0 gap-2 text-sm font-medium">
            Material de capacitación
            <textarea v-model="content.material" name="material" maxlength="50000" rows="5" required class="ds-input h-auto w-full py-2 font-normal"
                placeholder="Ej. Revisa la presentación y compara las señales de alerta de los dos mensajes." />
            <span class="text-xs font-normal text-muted">Explica qué deben estudiar los participantes, incluso si adjuntas un PDF o un video.</span>
        </label>
        <label class="grid min-w-0 content-start gap-2 text-sm font-medium">
            Enlace al video (opcional)
            <input v-model="content.video_url" name="video_url" type="url" pattern="https://.+" maxlength="2048" placeholder="https://" class="ds-input w-full min-w-0 font-normal" />
            <span class="text-xs font-normal text-muted">Usa HTTPS y comprueba que los participantes tengan acceso al video.</span>
        </label>
        <div class="grid min-w-0 content-start gap-2 text-sm">
            <label class="grid min-w-0 gap-2 font-medium">
                {{ current?.presentation ? 'Reemplazar presentación (opcional)' : 'Presentación (opcional)' }}
                <input type="file" accept="application/pdf,.pdf" name="presentation" class="ds-input w-full min-w-0 py-2 font-normal file:mr-2 file:cursor-pointer file:font-semibold file:text-brand"
                    @change="content.presentation = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                <span class="text-xs font-normal text-muted">PDF de hasta 10 MB. Puedes exportar las diapositivas a PDF.</span>
            </label>
            <label v-if="current?.presentation && !content.presentation" class="flex items-center gap-2">
                <input type="checkbox" name="remove_presentation" value="1" class="size-4 accent-brand" />
                Quitar el PDF de la nueva versión
            </label>
        </div>
    </section>
    <section v-if="!current" class="col-span-full grid min-w-0 gap-4 border-t border-line pt-5 sm:grid-cols-2">
        <h2 class="ds-title col-span-full flex items-center gap-2"><ListChecks aria-hidden="true" :size="19" /> Requisitos para obtener el certificado</h2>
        <label class="grid min-w-0 content-start gap-2 text-sm font-medium">
            Asistencia
            <select v-model="content.attendance_required" class="ds-input w-full min-w-0 font-normal" name="attendance_required">
                <option value="1">Obligatoria</option>
                <option value="0">Opcional</option>
            </select>
        </label>
        <label class="grid min-w-0 content-start gap-2 text-sm font-medium">
            Puntaje mínimo sobre 100
            <input v-model="content.minimum_score" type="number" name="minimum_score" :min="content.quiz.length ? 1 : 0" max="100"
                class="ds-input w-full min-w-0 font-normal" :required="content.attendance_required === '0' || !!content.quiz.length"
                :placeholder="content.attendance_required === '0' || content.quiz.length ? 'Ej. 80' : 'Sin evaluación'" @input="suggestedScore = false" />
        </label>
        <p class="col-span-full rounded-lg bg-soft p-3 text-sm" aria-live="polite">
            {{ content.attendance_required === '1' ? 'El responsable deberá registrar la asistencia con evidencia.' : 'Si la asistencia es opcional, debes definir un puntaje mínimo.' }}
            <template v-if="content.quiz.length">El cuestionario se corrige automáticamente. Puedes elegir un mínimo de 1 a 100 puntos.</template>
            <template v-else-if="content.minimum_score !== '' || content.attendance_required === '0'">Agrega preguntas para evaluar en línea o registra el resultado de una evaluación externa con evidencia.</template>
            <template v-else>Para certificar solo por asistencia, deja el puntaje vacío y continúa sin agregar preguntas.</template>
        </p>
    </section>
    <QuizEditor v-if="!current || minimum" v-model="content.quiz" :campaign="campaign" :current="questionCount" />
    <p v-if="current" class="col-span-full text-sm text-muted">
        Las personas pendientes deberán volver a revisar el material y aprobar el cuestionario vigente si corresponde. Se conservan las aprobaciones anteriores.
    </p>
</template>
