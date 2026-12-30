<script setup lang="ts">
import { computed, ref } from 'vue'
import TButton from '../../../Design/TButton.vue'
import { documentPeriod, versionDate } from '../Documents/libraryContent'
import PostForm from '../Evidence/PostForm.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import type { Cell, Controls } from '../types'
import { linkOptions, measureActions, type MeasureTask } from './controlMeasures'
import MeasureExecution from './MeasureExecution.vue'
import MeasureForm from './MeasureForm.vue'

const props = defineProps<{ data: Controls; cell: Cell; task: MeasureTask }>()
defineEmits<{ close: []; saved: [message: string] }>()
const cells = computed(() => props.data.matrix.flatMap(row => row.cells).filter(cell => measureActions(cell, props.data).manage))
const options = computed(() => linkOptions(props.data.measureOptions, props.data.measures, props.cell.id))
const selected = ref<number | ''>('')
const choice = computed(() => options.value.find(option => option.id === selected.value))
</script>

<template>
    <MeasureExecution v-if="task.mode === 'run'" :measure="task.measure" :cell :today="data.today" embedded
        @close="$emit('close')" @saved="$emit('saved', 'Prueba enviada a revisión.')"/>
    <MeasureForm v-else-if="task.mode !== 'link'" :cells :positions="data.positions" :today="data.today"
        :measure="task.mode === 'edit' ? task.measure : null" :initial="task.mode === 'create' ? cell.id : undefined"
        @close="$emit('close')" @saved="$emit('saved', task.mode === 'create' ? 'Medida agregada.' : 'Medida actualizada.')"/>
    <WorkDialog v-else title="Vincular medida existente" :dirty="!!selected" v-slot="{ cancel }" @close="$emit('close')">
        <PostForm :action="'/controles/medidas/'+selected+'/vincular'" submit="Vincular medida"
            :disabled="!choice" @saved="$emit('saved', 'Medida vinculada.')">
            <input type="hidden" name="decision_id" :value="cell.id">
            <div class="col-span-full grid gap-1">
                <p class="font-semibold">{{ cell.code }} · {{ cell.name }}</p>
                <p>{{ cell.company }} · {{ cell.service }} · {{ documentPeriod(cell.period_from, cell.period_until) }}</p>
                <p class="text-sm text-muted">Se comparte el procedimiento. Cada alcance conserva sus propias pruebas y resultados.</p>
            </div>
            <label class="col-span-full">Medida
                <select v-model="selected" required>
                    <option value="">Selecciona una medida</option>
                    <option v-for="option in options" :key="option.id" :value="option.id">
                        {{ option.name }} · {{ option.owner }} · #{{ option.id }}
                    </option>
                </select>
            </label>
            <div v-if="choice" class="col-span-full grid gap-2 rounded-lg bg-soft p-4 wrap-anywhere">
                <p class="font-semibold">{{ choice.name }}</p>
                <p class="text-muted">{{ choice.owner }} · Cada {{ choice.interval_days }} días · Próxima prueba
                    {{ versionDate(choice.first_due_on < data.today ? data.today : choice.first_due_on) }}</p>
                <p class="whitespace-pre-line">{{ choice.procedure }}</p>
            </div>
            <template #actions="{processing}">
                <TButton variant="ghost" :disabled="processing" @click="selected ? cancel() : $emit('close')">Cancelar</TButton>
            </template>
        </PostForm>
    </WorkDialog>
</template>
