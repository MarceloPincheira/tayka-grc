<script setup lang="ts">
import { computed, ref } from 'vue'
import { Search } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import PositionField from '../../../Design/PositionField.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import PostForm from './PostForm.vue'
import TextInput from '../Shared/TextInput.vue'
import ControlTargets from '../Shared/ControlTargets.vue'
import { groupControlTargets } from '../Shared/controlTargets'
import { versionDate } from '../Documents/libraryContent'
import { requestScopes } from './requestBatches'
import { sharedPeriod, type Evidence } from '../types'

const props = defineProps<Pick<Evidence,'positions'|'staffed'|'decisions'> & { initial?:number; requireInitial?:boolean }>()
defineEmits<{ close:[]; saved:[] }>()
const selected = ref<number[]>(props.initial ? [props.initial] : [])
const search = ref('')
const from = ref('')
const until = ref('')
const dirty = ref(false)
const interval = ref(0)
const scopes = computed(() => requestScopes(props.decisions, props.initial, props.requireInitial))
const choices = computed(() => groupControlTargets(scopes.value, search.value))
const period = computed(() => sharedPeriod(scopes.value.filter(scope => selected.value.includes(scope.id))))
function markChanged(event: Event) {
    if (event.target instanceof HTMLElement && event.target.hasAttribute('name')) dirty.value = true
}
</script>

<template>
    <WorkDialog title="Solicitar evidencia" :dirty @input="markChanged" @close="$emit('close')">
        <PostForm action="/evidencias/solicitudes" submit="Crear solicitud" :disabled="!positions.length || !period?.overlaps" @saved="$emit('saved')">
            <TextInput label="Evidencia solicitada" name="title"/>
            <PositionField :positions :staffed task/>
            <fieldset class="col-span-full grid gap-3">
                <legend class="mb-2 font-semibold">Controles de la solicitud</legend>
                <p v-if="requireInitial && !scopes.length" role="alert" class="text-danger">El alcance de origen ya no está disponible.</p>
                <p v-else-if="requireInitial" class="text-sm text-muted">Esta solicitud incluye el alcance de la ficha. Puedes agregar otros alcances.</p>
                <TField v-if="decisions.length>5" v-model="search" type="search" label="Buscar por código, nombre, empresa o servicio" @keydown.enter.prevent>
                    <template #icon><Search/></template>
                </TField>
                <p class="text-sm text-muted" role="status">
                    {{ selected.length ? 'Seleccionados · '+selected.length+' de 100 como máximo' : 'Selecciona al menos un control para crear la solicitud.' }}
                    <span v-if="search"> · {{ choices.length ? 'Solo se marcan los alcances que coinciden con la búsqueda.' : 'Sin coincidencias. Cambia la búsqueda.' }}</span>
                </p>
                <ControlTargets v-show="choices.length" v-model="selected" :groups="choices" :limit="100"
                    class="max-h-60 overflow-y-auto rounded-lg border border-line p-2" @update:model-value="dirty = true"/>
                <input v-for="id in selected" :key="id" type="hidden" name="decision_ids[]" :value="id">
            </fieldset>
            <p v-if="period && !period.overlaps" role="alert" class="col-span-full text-danger">Los alcances no comparten fechas. Quita un alcance o crea solicitudes separadas.</p>
            <p v-else-if="period" role="status" class="col-span-full text-muted">El período solicitado debe estar entre el {{ versionDate(period.start) }} y el {{ versionDate(period.end) }}.</p>
            <label>Período desde<input v-model="from" type="date" name="period_from" :min="period?.start" :max="period?.end" required></label>
            <label>Período hasta<input v-model="until" type="date" name="period_until" :min="from || period?.start" :max="period?.end" required></label>
            <label>Plazo de entrega<input type="date" name="due_on" :min="until || from" required></label>
            <label>Repetir cada cuántos días<input v-model.number="interval" type="number" min="0" max="3650" name="interval_days" required aria-describedby="repeat-help"></label>
            <div class="col-span-full grid gap-2">
                <div role="group" aria-label="Frecuencia de la solicitud" class="flex flex-wrap gap-2">
                    <TButton v-for="days in [0, 7, 14, 30]" :key="days" size="sm" :aria-pressed="interval === days"
                        :variant="interval === days ? 'primary' : 'secondary'" @click="interval = days; dirty = true">
                        {{ days ? 'Cada ' + days + ' días' : 'Una sola vez' }}
                    </TButton>
                </div>
                <p id="repeat-help" class="text-sm text-muted">
                    {{ interval > 0 ? 'Cada período tendrá su propio plazo y revisión mientras esté dentro del alcance.' : 'Con 0 días se crea una única solicitud. Para programarla, elige una frecuencia o escribe un número de días.' }}
                </p>
            </div>
        </PostForm>
    </WorkDialog>
</template>
