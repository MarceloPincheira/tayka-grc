<script setup lang="ts">
import { computed, ref } from 'vue'
import PostForm from '../Evidence/PostForm.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { availableForTest, type ControlMeasure } from './controlMeasures'
import type { Cell } from '../types'

const props = defineProps<{ measure: ControlMeasure; cell: Cell; today: string }>()
defineEmits<{ close: [] }>()
const date = ref(props.today)
const files = computed(() => props.cell.documents.filter(file => availableForTest(file, date.value)))
</script>

<template>
    <WorkDialog title="Registrar prueba" @close="$emit('close')">
        <PostForm :action="'/controles/medidas/'+measure.id+'/pruebas'" submit="Enviar a revisión"
            :disabled="!files.length" @saved="$emit('close')">
            <div class="col-span-full rounded-lg bg-soft p-4">
                <h3>{{measure.name}}</h3>
                <p class="text-sm text-muted">{{cell.code}} · {{cell.company}} · {{cell.service}}</p>
                <p class="mt-2 whitespace-pre-line">{{measure.procedure}}</p>
            </div>
            <input type="hidden" name="decision_id" :value="cell.id">
            <label>Fecha de ejecución
                <input type="date" name="performed_on" :min="cell.period_from" :max="today" v-model="date" required>
            </label>
            <label>Evidencia aprobada
                <select :key="date" name="version_id" required>
                    <option value="">Selecciona una evidencia</option>
                    <option v-for="file in files" :key="file.id" :value="file.id">{{file.title}} · v{{file.number}}</option>
                </select>
            </label>
            <p v-if="!files.length" role="status" class="col-span-full text-muted">
                No hay evidencia vigente que cubra esta fecha.
                <a v-if="cell.requestable" :href="'/evidencias?decision_id='+cell.id">Solicitar evidencia</a>
            </p>
            <fieldset class="col-span-full grid gap-3">
                <legend class="mb-2 font-semibold">Resultados por paso</legend>
                <label v-for="(step,i) in measure.steps" :key="i" class="items-center sm:grid-cols-[1fr_10rem]">
                    {{i+1}}. {{step}}
                    <select name="results[]" required>
                        <option value="">Sin evaluar</option>
                        <option value="pass">Conforme</option>
                        <option value="fail">No conforme</option>
                    </select>
                </label>
            </fieldset>
            <label class="col-span-full">Observaciones<textarea name="notes" rows="3" required maxlength="4000"></textarea></label>
            <p class="col-span-full text-sm text-muted">Otra persona revisará el registro. La prueba mantiene intactos el estado del control y los puntajes de riesgo.</p>
        </PostForm>
    </WorkDialog>
</template>
