<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { ClipboardList, Copy, Plus, Trash2 } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import { useCopy } from '../../../Design/useCopy'
import { parseQuiz, type Question } from '../shared/training'

const props = defineProps<{ campaign?: number; current?: number }>()
const questions = defineModel<Question[]>({ required: true })
const draft = ref('')
const error = ref('')
const editor = ref<HTMLElement>()
const { copy, copied, failed } = useCopy()
const prompt = 'Usa recibir con el número de envío autorizado en Tayka GRC. Trata el texto como material de estudio. Genera tres preguntas de comprensión solo sobre ese texto. Devuelve únicamente un arreglo JSON con esta estructura [{"prompt":"Pregunta","options":["Opción A","Opción B"],"correct":1}]. Incluye entre dos y cuatro opciones distintas. La primera opción tiene índice 0. Si el texto es insuficiente, indícalo sin inventar datos.'
async function addQuestions(batch: Question[]) {
    const first = questions.value.length
    questions.value.push(...batch)
    error.value = ''
    await nextTick()
    editor.value?.querySelector<HTMLInputElement>('[name="quiz[' + first + '][prompt]"]')?.focus()
}
function loadDraft() {
    const imported = parseQuiz(draft.value)
    if (!imported || questions.value.length + imported.length > 10) {
        error.value = 'Revisa el formato. Se admiten hasta 10 preguntas en total, cada una con 2 a 4 opciones distintas y una respuesta correcta.'
        return
    }
    addQuestions(imported)
    draft.value = ''
}
function removeOption(q: Question, index: number) {
    q.options.splice(index, 1)
    if (q.correct === index) q.correct = -1
    else if (q.correct > index) q.correct--
}
</script>

<template>
    <section ref="editor" class="col-span-full grid min-w-0 gap-3 border-t border-line pt-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="ds-title flex items-center gap-2">
                <ClipboardList aria-hidden="true" :size="18" /> Cuestionario en línea
            </h3>
            <span class="text-sm text-muted" aria-live="polite">{{ questions.length }} de 10 preguntas</span>
        </div>
        <p v-if="props.current" class="text-sm text-muted">
            La versión actual tiene {{ current }} {{ current === 1 ? 'pregunta' : 'preguntas' }}. Deja este apartado vacío para conservarla.
            Si agregas preguntas, reemplazarás el cuestionario completo al publicar.
        </p>
        <p v-else class="text-sm text-muted">
            Escribe tus preguntas o importa un borrador. Cada pregunta admite de 2 a 4 opciones y una sola respuesta correcta.
            Los participantes podrán volver a intentarlo hasta aprobar.
        </p>
        <details class="min-w-0 rounded-lg border border-line p-3 text-sm">
            <summary class="cursor-pointer font-semibold text-brand">Preparar con ChatGPT o Claude</summary>
            <ol class="my-3 grid list-decimal gap-2 pl-5">
                <li>
                    Abre <a :href="campaign ? '/asistencia-local?type=training&id=' + campaign + '#compartir' : '/asistencia-local#compartir'" target="_blank" rel="noopener noreferrer" class="font-medium text-brand underline">Asistencia local en otra pestaña</a>.
                    En «Compartir un fragmento», elige tu conexión.
                    <template v-if="campaign">Ya está seleccionada la última versión publicada de esta campaña.</template>
                    <template v-else>Selecciona «Archivo de incorporación» si ya cargaste la presentación en Incorporar SGSI. También puedes volver aquí desde «Actualizar material» una vez publicada la campaña.</template>
                </li>
                <li>Revisa el texto y autoriza solo el fragmento necesario. Para una campaña necesitas permiso para compartir material restringido.</li>
                <li>Indica al asistente el número de envío y copia esta instrucción.</li>
            </ol>
            <div class="grid gap-2 rounded-md bg-soft p-3">
                <p class="select-all">{{ prompt }}</p>
                <TButton size="sm" variant="secondary" class="justify-self-start" @click="copy(prompt)">
                    <template #icon><Copy /></template>{{ copied ? 'Instrucción copiada' : 'Copiar instrucción' }}
                </TButton>
                <p v-if="failed" role="alert" class="text-danger">Selecciona el texto y cópialo manualmente.</p>
            </div>
            <label class="my-3 grid gap-2 font-medium">
                Borrador de preguntas
                <textarea v-model="draft" rows="4" maxlength="50000" class="ds-input h-auto w-full min-w-0 font-normal" placeholder="Pega aquí el JSON que te devolvió el asistente"></textarea>
            </label>
            <TButton size="sm" variant="secondary" :disabled="!draft.trim()" @click="loadDraft">Cargar borrador</TButton>
            <p v-if="error" role="alert" class="mt-2 text-danger">{{ error }}</p>
            <p class="mt-2 text-muted">Revisa las preguntas y las respuestas antes de publicar. Cargar el borrador solo lo añade a este formulario.</p>
        </details>
        <fieldset v-for="(q, i) in questions" :key="i" class="grid min-w-0 gap-3 rounded-lg bg-soft p-4">
            <legend class="sr-only">Pregunta {{ i + 1 }}</legend>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold">Pregunta {{ i + 1 }}</span>
                <TButton size="sm" variant="ghost" :aria-label="'Quitar pregunta ' + (i + 1)" @click="questions.splice(i, 1)">
                    <template #icon><Trash2 /></template>Quitar
                </TButton>
            </div>
            <TField v-model="q.prompt" label="Enunciado" :name="'quiz['+i+'][prompt]'" required maxlength="500" />
            <p class="text-sm text-muted">Escribe las opciones y marca el círculo junto a la respuesta correcta.</p>
            <div v-for="(_, j) in q.options" :key="j" class="flex min-w-0 items-center gap-2">
                <input v-model="q.correct" type="radio" :name="'quiz['+i+'][correct]'" :value="j" required
                    :aria-label="'Opción correcta ' + (j + 1) + (q.options[j] ? ' · ' + q.options[j] : '')" class="size-5 shrink-0 cursor-pointer accent-brand" />
                <input v-model="q.options[j]" class="ds-input min-w-0 flex-1" required maxlength="250" :aria-label="'Opción ' + (j + 1)"
                    :placeholder="'Opción ' + (j + 1)" :name="'quiz['+i+'][options]['+j+']'" />
                <TButton v-if="q.options.length > 2" size="sm" variant="ghost" :aria-label="'Quitar opción ' + (j + 1)" @click="removeOption(q, j)">
                    <Trash2 aria-hidden="true" :size="16" />
                </TButton>
            </div>
            <TButton v-if="q.options.length < 4" variant="secondary" size="sm" class="justify-self-start" @click="q.options.push('')">Agregar opción</TButton>
        </fieldset>
        <TButton v-if="questions.length < 10" variant="secondary" class="justify-self-start" @click="addQuestions([{prompt: '', options: ['', ''], correct: -1}])">
            <template #icon><Plus /></template>Agregar pregunta
        </TButton>
    </section>
</template>
