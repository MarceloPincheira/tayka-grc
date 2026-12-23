<script setup lang="ts">
import TStatus from '../../../Design/TStatus.vue'
import ContextPanel from '../../Workspace/Operations/ContextPanel.vue'
import { versionDate } from '../Documents/libraryContent'
import PostForm from '../Evidence/PostForm.vue'
import type { Cell } from '../types'
import { availableForTest, resultLabel, reviewLabel, type ControlMeasure, type MeasureRun } from './controlMeasures'

defineProps<{ measure: ControlMeasure; cell: Cell; runs: MeasureRun[]; allowReview?: boolean }>()
</script>

<template>
    <details v-for="run in runs" :key="run.id" class="rounded-lg border border-line p-3">
        <summary class="cursor-pointer">
            Prueba del {{ versionDate(run.performed_on) }}
            <TStatus class="ml-1" :tone="run.results.includes('fail') ? 'danger' : 'success'">{{ resultLabel(run.results) }}</TStatus>
            <TStatus class="ml-1" :tone="run.approved === null ? 'warning' : 'neutral'">{{ reviewLabel(run.approved) }}</TStatus>
        </summary>
        <p class="text-sm text-muted">Ejecutó {{ run.author }}</p>
        <ol class="my-3 list-decimal space-y-1 pl-5">
            <li v-for="(result, i) in run.results" :key="i">{{ measure.steps[i] }} · <strong>{{ resultLabel([result]) }}</strong></li>
        </ol>
        <p class="whitespace-pre-line">{{ run.notes }}</p>
        <a v-if="run.version_id" :href="'/evidencias/versiones/'+run.version_id">Evidencia #{{ run.version_id }}</a>
        <p v-else class="text-muted">Evidencia sin acceso de lectura.</p>
        <div v-if="run.approved !== null" class="mt-3 rounded-lg bg-soft p-3">
            <p class="text-sm text-muted">Revisó {{ run.reviewer }} · {{ versionDate(run.reviewed_on) }}</p>
            <p class="whitespace-pre-line">{{ run.comment }}</p>
        </div>
        <PostForm v-else-if="allowReview && run.can_review" class="mt-4" :action="'/controles/pruebas/'+run.id+'/revisar'" submit="Guardar revisión">
            <label>Revisión del registro
                <select name="approved" required>
                    <option value="">Elige una opción</option>
                    <option v-if="cell.documents.some(f=>f.id===run.version_id && availableForTest(f,run.performed_on))" value="1">Aprobar registro</option>
                    <option value="0">Rechazar registro</option>
                </select>
            </label>
            <label>Motivo<textarea name="comment" required maxlength="4000"></textarea></label>
            <p class="col-span-full text-sm text-muted">Aprobar el registro actualiza la próxima revisión y conserva el resultado de cada paso. Se requiere evidencia vigente.</p>
        </PostForm>
        <ContextPanel v-if="run.approved && run.results.includes('fail')" kind="prueba" :id="run.id" label="Acción correctiva" class="mt-3" />
    </details>
</template>
