<script setup lang="ts">
import { computed, ref } from 'vue'
import TButton from '../../../Design/TButton.vue'
import { documentPeriod, versionDate } from '../Documents/libraryContent'
import PostForm from '../Evidence/PostForm.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { availableForTest, executionWindow, type ControlMeasure } from './controlMeasures'
import type { Cell } from '../types'

const props = defineProps<{ measure: ControlMeasure; cell: Cell; today: string; embedded?: boolean }>()
defineEmits<{ close: []; saved: [] }>()
const dirty = ref(false)
const date = ref(props.today)
const from = computed(() => executionWindow(props.cell, props.today,
    props.measure.applications.find(item => item.decision_id === props.cell.id)?.linked_on ?? null).from)
const files = computed(() => date.value >= from.value && date.value <= props.today
    ? props.cell.documents.filter(file => availableForTest(file, date.value)) : [])
const periods = computed(() => [...new Set(props.cell.documents
    .filter(file => file.available_today && file.period_from <= props.today && file.period_until >= from.value)
    .map(file => documentPeriod(file.period_from < from.value ? from.value : file.period_from,
        file.period_until > props.today ? props.today : file.period_until)))])
</script>

<template>
    <WorkDialog title="Registrar prueba" :dirty v-slot="{ cancel }" @input="dirty=true" @close="$emit('close')">
        <PostForm :action="'/controles/medidas/'+measure.id+'/pruebas'" submit="Enviar a revisión"
            :disabled="!files.length" sticky-actions @saved="$emit('saved')">
            <div class="col-span-full rounded-lg bg-soft p-4">
                <h3>{{measure.name}}</h3>
                <p class="text-sm text-muted">{{cell.code}} · {{cell.company}} · {{cell.service}}</p>
                <p class="mt-2 whitespace-pre-line">{{measure.procedure}}</p>
            </div>
            <input type="hidden" name="decision_id" :value="cell.id">
            <label>Fecha de ejecución
                <input type="date" name="performed_on" :min="from" :max="today" v-model="date" required>
                <span v-if="from > cell.period_from" class="text-xs text-muted">Medida vinculada el {{ versionDate(from) }}</span>
            </label>
            <label>Evidencia aprobada
                <select :key="date" name="version_id" required :disabled="!files.length">
                    <option value="">Selecciona una evidencia</option>
                    <option v-for="file in files" :key="file.id" :value="file.id">{{file.title}} · v{{file.number}}</option>
                </select>
            </label>
            <p v-if="!files.length" role="status" class="col-span-full text-muted">
                No hay evidencia vigente que cubra esta fecha.
                <span v-if="periods.length">Fechas con respaldo · {{ periods.join(' · ') }}</span>
                <span v-else-if="embedded">Vuelve a la ficha y abre Evidencias para consultar los respaldos.</span>
                <a v-else-if="cell.requestable" :href="'/evidencias?decision_id='+cell.id">Solicitar evidencia</a>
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
            <template #actions="{processing}"><TButton variant="ghost" :disabled="processing" @click="dirty ? cancel() : $emit('close')">Cancelar</TButton></template>
        </PostForm>
    </WorkDialog>
</template>
