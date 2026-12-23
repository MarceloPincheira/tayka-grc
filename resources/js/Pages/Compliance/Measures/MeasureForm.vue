<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import { documentPeriod } from '../Documents/libraryContent'
import PostForm from '../Evidence/PostForm.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { stepsFromText, type ControlMeasure } from './controlMeasures'
import { matches, type Cell, type Name } from '../types'

const props = defineProps<{ cells: Cell[]; positions: Name[]; today: string; measure: ControlMeasure | null; initial?: number }>()
defineEmits<{ close: []; saved: [] }>()
const name = ref(props.measure?.name ?? '')
const dirty = ref(false)
const owner = ref(props.measure?.owner_position_id ?? '')
const due = ref(props.measure?.first_due_on ?? props.today)
const interval = ref(props.measure?.interval_days ?? '')
const procedure = ref(props.measure?.procedure ?? '')
const checklist = ref(props.measure?.steps.join('\n') ?? '')
const steps = computed(() => stepsFromText(checklist.value))
const filter = ref('')
const selected = ref(props.measure?.applications.map(item => item.decision_id) ?? (props.initial ? [props.initial] : []))
const options = computed(() => props.cells.filter(c => props.measure ? selected.value.includes(c.id)
    : c.id === props.initial || matches([c.code, c.name, c.company, c.service].join(' '), filter.value))
    .sort((a,b) => Number(b.id === props.initial) - Number(a.id === props.initial)))
const missingOrigin = computed(() => props.initial && !props.cells.some(c => c.id === props.initial))
watch([name, owner, due, interval, procedure, checklist, selected], () => { dirty.value = true }, { once: true })
</script>

<template>
    <WorkDialog :title="measure ? 'Editar medida' : initial ? 'Agregar medida' : 'Nueva medida'" :dirty
        v-slot="{ cancel }" @close="$emit('close')">
        <PostForm :action="measure ? '/controles/medidas/' + measure.id : '/controles/medidas'"
            :submit="measure ? 'Guardar cambios' : 'Guardar medida'" :disabled="!!missingOrigin || !selected.length"
            sticky-actions @saved="$emit('saved')">
            <TField name="name" label="Nombre de la medida" v-model="name" required maxlength="255"/>
            <label>Cargo responsable
                <select v-model="owner" name="owner_position_id" required>
                    <option value="">Selecciona un cargo</option>
                    <option v-for="position in positions" :key="position.id" :value="position.id">{{position.name}}</option>
                </select>
            </label>
            <label>Primera revisión<input type="date" name="first_due_on" v-model="due" required></label>
            <label>Periodicidad en días<input type="number" min="1" max="3650" name="interval_days" v-model="interval" required></label>
            <label class="col-span-full">Procedimiento de prueba
                <textarea name="procedure" v-model="procedure" rows="2" maxlength="10000" required></textarea>
            </label>
            <label class="col-span-full">Pasos de comprobación
                <textarea v-model="checklist" rows="3" placeholder="Escribe un paso por línea" required></textarea>
                <span class="text-xs text-muted">{{steps.length}} de 100 pasos · Una comprobación por línea</span>
            </label>
            <input v-for="(step,i) in steps" :key="i" type="hidden" name="steps[]" :value="step">
            <fieldset class="col-span-full grid gap-2">
                <legend class="mb-2 font-semibold">Controles y alcances · {{ selected.length === 1 ? '1 seleccionado' : selected.length+' seleccionados' }}</legend>
                <p v-if="missingOrigin" role="alert" class="text-danger">El alcance de origen ya no está disponible.</p>
                <p v-else-if="measure" class="text-sm text-muted">Los cambios se aplicarán a todos los alcances vinculados.</p>
                <p v-else-if="initial" class="text-sm text-muted">El alcance de esta ficha queda incluido. Puedes agregar otros.</p>
                <p v-else-if="!selected.length" class="text-sm text-muted">Selecciona al menos un alcance.</p>
                <TField v-if="!measure && cells.length > 1" label="Buscar control, empresa o servicio" type="search"
                    v-model="filter" @keydown.enter.prevent/>
                <div class="max-h-60 overflow-y-auto divide-y divide-line">
                    <label v-for="c in options" :key="c.id">
                        <input type="checkbox" :disabled="!!measure || c.id===initial" v-model="selected" :value="c.id">
                        <span>{{c.code}} · {{c.name}}
                            <span class="block text-xs text-muted">{{c.company}} · {{c.service}} · {{documentPeriod(c.period_from, c.period_until)}}</span>
                        </span>
                    </label>
                    <p v-if="!options.length" class="text-muted">No hay decisiones aplicables que coincidan con la búsqueda.</p>
                </div>
                <input v-for="id in selected" :key="id" type="hidden" name="decision_ids[]" :value="id">
            </fieldset>
            <template #actions="{processing}"><TButton variant="ghost" :disabled="processing" @click="dirty ? cancel() : $emit('close')">Cancelar</TButton></template>
        </PostForm>
    </WorkDialog>
</template>
