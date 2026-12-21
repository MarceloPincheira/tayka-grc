<script setup lang="ts">
import { computed, ref } from 'vue'
import TField from '../../../Design/TField.vue'
import PostForm from '../Evidence/PostForm.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { stepsFromText } from './controlMeasures'
import { matches, type Cell, type Name } from '../types'

const props = defineProps<{ cells: Cell[]; positions: Name[]; today: string }>()
defineEmits<{ close: [] }>()
const name = ref('')
const checklist = ref('')
const steps = computed(() => stepsFromText(checklist.value))
const filter = ref('')
const selected = ref<number[]>([])
const options = computed(() => props.cells.filter(c => matches([c.code, c.name, c.company, c.service].join(' '), filter.value)))
</script>

<template>
    <WorkDialog title="Nueva medida" @close="$emit('close')">
        <PostForm action="/controles/medidas" submit="Guardar medida" @saved="$emit('close')">
            <TField name="name" label="Nombre de la medida" v-model="name" required maxlength="255"/>
            <label>Cargo responsable
                <select name="owner_position_id" required>
                    <option value="">Selecciona un cargo</option>
                    <option v-for="position in positions" :key="position.id" :value="position.id">{{position.name}}</option>
                </select>
            </label>
            <label>Primera revisión<input type="date" name="first_due_on" :value="today" required></label>
            <label>Periodicidad en días<input type="number" min="1" max="3650" name="interval_days" required></label>
            <label class="col-span-full">Procedimiento de prueba
                <textarea name="procedure" rows="2" maxlength="10000" required></textarea>
            </label>
            <label class="col-span-full">Pasos de comprobación
                <textarea v-model="checklist" rows="3" placeholder="Escribe un paso por línea" required></textarea>
                <span class="text-xs text-muted">{{steps.length}} de 100 pasos · Una comprobación por línea</span>
            </label>
            <input v-for="(step,i) in steps" :key="i" type="hidden" name="steps[]" :value="step">
            <fieldset class="col-span-full grid gap-2">
                <legend class="mb-2 font-semibold">Aplicaciones de la medida · {{selected.length}} seleccionadas</legend>
                <TField label="Buscar control, empresa o servicio" type="search" v-model="filter"/>
                <div class="max-h-60 overflow-y-auto divide-y divide-line">
                    <label v-for="c in options" :key="c.id">
                        <input type="checkbox" v-model="selected" :value="c.id">
                        <span>{{c.code}} · {{c.name}}
                            <span class="block text-xs text-muted">{{c.company}} · {{c.service}} · {{c.period_from}} al {{c.period_until}}</span>
                        </span>
                    </label>
                    <p v-if="!options.length" class="text-muted">No hay decisiones aplicables que coincidan con la búsqueda.</p>
                </div>
                <input v-for="id in selected" :key="id" type="hidden" name="decision_ids[]" :value="id">
            </fieldset>
        </PostForm>
    </WorkDialog>
</template>
