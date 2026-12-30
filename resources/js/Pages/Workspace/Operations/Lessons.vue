<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import RecordForm from './RecordForm.vue'
import type { Lesson, Option } from './types'

defineProps<{
    source: string
    id: number
    lessons: Lesson[]
    manage: boolean
    actions: Option[]
    prior: Option[]
}>()
</script>

<template>
    <div class="grid min-w-0 gap-3">
        <article v-for="lesson in lessons" :key="lesson.id" class="grid gap-1 border-t border-line py-3">
            <p class="font-semibold">{{ lesson.recommendation }}</p>
            <p>Causa · {{ lesson.cause }}</p>
            <p>Resultado · {{ lesson.result }}</p>
            <p class="text-sm text-muted">{{ lesson.author }}<span v-if="lesson.responsible"> · Cargo {{ lesson.responsible }}</span></p>
            <Link :href="'/acciones?id=' + lesson.action" class="w-fit text-brand underline">Acción de mejora #{{ lesson.action }}</Link>
            <p v-if="lesson.prior" class="text-sm text-muted">Lección previa #{{ lesson.prior }}</p>
        </article>
        <p v-if="!lessons.length" class="text-muted">Sin lecciones registradas.</p>
        <details v-if="manage && actions.length">
            <summary class="cursor-pointer font-semibold text-brand">Registrar lección aprendida</summary>
            <RecordForm :path="'leccion/' + id" label="Guardar lección">
                <input type="hidden" name="origin" :value="source" />
                <label>Causa<textarea class="ds-input" name="cause" required /></label>
                <label>Resultado<textarea class="ds-input" name="result" required /></label>
                <label>Recomendación<textarea class="ds-input" name="recommendation" required /></label>
                <label>Acción de mejora
                    <select class="ds-input" name="action" required>
                        <option value="">Seleccionar</option>
                        <option v-for="action in actions" :key="action.id" :value="action.id">{{ action.name }}</option>
                    </select>
                </label>
                <label v-if="prior.length">Lección previa
                    <select class="ds-input" name="prior">
                        <option value="">Ninguna</option>
                        <option v-for="item in prior" :key="item.id" :value="item.id">{{ item.name }}</option>
                    </select>
                </label>
            </RecordForm>
        </details>
        <p v-else-if="manage" class="text-muted">Registra primero una acción de mejora de esta empresa.</p>
    </div>
</template>
