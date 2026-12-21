<script setup lang="ts">
import { computed, ref } from 'vue'
import { Search } from 'lucide-vue-next'
import TField from '../../../Design/TField.vue'
import PositionField from '../../../Design/PositionField.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import PostForm from './PostForm.vue'
import TextInput from '../Shared/TextInput.vue'
import { matches, sharedPeriod, type Evidence } from '../types'

const props = defineProps<Pick<Evidence,'positions'|'staffed'|'decisions'> & { initial?:number }>()
defineEmits<{ close:[]; saved:[] }>()
const selected = ref<number[]>(props.initial ? [props.initial] : [])
const search = ref('')
const from = ref('')
const until = ref('')
const choices = computed(() => new Set(props.decisions.filter(item => matches(item.label,search.value)).map(item=>item.id)))
const scopes = computed(() => props.initial
    ? [...props.decisions].sort((a,b) => Number(b.id===props.initial) - Number(a.id===props.initial))
    : props.decisions)
const period = computed(() => sharedPeriod(props.decisions.filter(scope => selected.value.includes(scope.id))))
</script>

<template>
    <WorkDialog title="Solicitar evidencia" @close="$emit('close')">
        <PostForm action="/evidencias/solicitudes" submit="Crear solicitud" :disabled="!positions.length || !period?.overlaps" @saved="$emit('saved')">
            <TextInput label="Evidencia solicitada" name="title"/>
            <PositionField :positions :staffed task/>
            <fieldset class="col-span-full grid gap-3">
                <legend class="mb-2 font-semibold">Controles y alcances de la tarea</legend>
                <TField v-if="decisions.length>5" v-model="search" type="search" label="Buscar empresa, servicio o control" @keydown.enter.prevent>
                    <template #icon><Search/></template>
                </TField>
                <p class="text-sm text-muted" role="status">
                    {{ selected.length ? 'Seleccionados · '+selected.length+' de 100 como máximo' : 'Selecciona al menos un alcance para crear la solicitud.' }}
                    <span v-if="search"> · {{ choices.size ? choices.size+' coincidencias' : 'Sin coincidencias. Cambia la búsqueda.' }}</span>
                </p>
                <div v-show="choices.size" class="max-h-48 overflow-y-auto rounded-lg border border-line p-3">
                    <label v-for="d in scopes" v-show="choices.has(d.id)" :key="d.id">
                        <input v-model="selected" type="checkbox" name="decision_ids[]" :value="d.id"
                            :disabled="selected.length>=100 && !selected.includes(d.id)">{{d.label}}
                    </label>
                </div>
            </fieldset>
            <p v-if="period && !period.overlaps" role="alert" class="col-span-full text-danger">Los alcances no comparten fechas. Quita un alcance o crea solicitudes separadas.</p>
            <p v-else-if="period" role="status" class="col-span-full text-muted">El período solicitado debe estar entre el {{period.start}} y el {{period.end}}.</p>
            <label>Período desde<input v-model="from" type="date" name="period_from" :min="period?.start" :max="period?.end" required></label>
            <label>Período hasta<input v-model="until" type="date" name="period_until" :min="from || period?.start" :max="period?.end" required></label>
            <label>Plazo de entrega<input type="date" name="due_on" :min="until || from" required></label>
            <label>Repetir cada cuántos días<input type="number" value="0" min="0" max="3650" name="interval_days" required aria-describedby="repeat-help"></label>
            <p id="repeat-help" class="col-span-full text-muted">Usa 0 para una solicitud única. Cada período tendrá su propio plazo y revisión por evidencia.</p>
        </PostForm>
    </WorkDialog>
</template>
