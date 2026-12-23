<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import PositionField from '../../../Design/PositionField.vue'
import TButton from '../../../Design/TButton.vue'
import { assessmentDraft } from './assessment'
import { measuresForControl } from '../Measures/controlMeasures'
import { versionDate } from '../Documents/libraryContent'
import { maturityLevels, maturityScale } from '../Maturity/maturityScale'
import PostForm from '../Evidence/PostForm.vue'
import type { Cell, Controls } from '../types'

const props = defineProps<{
    mode: 'assess' | 'assign' | 'reuse'
    cell: Cell
    data: Controls
    reusable: Controls['evidence']
}>()
defineEmits<{ cancel: [], saved: [], dirty: [] }>()
const operation = {
    assess: { title: 'Nueva evaluación', path: 'evaluaciones', submit: 'Guardar evaluación' },
    assign: { title: 'Asignar cargo responsable', path: 'cargo', submit: 'Asignar cargo' },
    reuse: { title: 'Reutilizar respaldo', path: 'reutilizar', submit: 'Vincular evidencia' },
}[props.mode]
const latest = computed(() => props.cell.history[0])
const measures = computed(() => measuresForControl(props.data.measures, props.cell.id))
const historical = computed(() => props.data.filters.date && props.data.filters.date !== props.data.today)
const availableEvidence = computed(() => props.cell.documents.filter(file => file.available_today))
const draft = ref(assessmentDraft(latest.value, availableEvidence.value, props.data.policies))
const rating = computed(() => draft.value.detailed || draft.value.current_level !== '' || draft.value.target_level !== '')
const disabled = computed(() => props.mode === 'reuse' ? !props.reusable.length
    : !props.data.positions.length || (props.mode === 'assess' && draft.value.detailed && !availableEvidence.value.length))
const title = ref<HTMLElement>()
onMounted(() => title.value?.focus())
</script>

<template>
    <section class="grid gap-4" @input="$emit('dirty')" @change="$emit('dirty')">
        <h3 ref="title" tabindex="-1">{{ operation.title }}</h3>
        <PostForm sticky-actions :action="'/controles/decisiones/'+cell.id+'/'+operation.path" :submit="operation.submit"
            :disabled @saved="$emit('saved')">
            <template #actions="{ processing }">
                <TButton variant="secondary" :disabled="processing" @click="$emit('cancel')">Cancelar</TButton>
            </template>
            <template v-if="mode==='assign'">
                <p class="col-span-full text-muted">Se conservan la justificación, la autoría y las evaluaciones anteriores.</p>
                <PositionField :positions="data.positions" :staffed="data.staffed" :company-id="cell.company_id"/>
            </template>
            <label v-else-if="mode==='reuse'" class="col-span-full">Evidencia vigente
                <select required name="version_id">
                    <option v-for="v in reusable" :key="v.id" :value="v.id">{{v.title}} · v{{v.number}} · {{v.period_from}} al {{v.period_until}}</option>
                </select>
            </label>
            <template v-else>
                <p v-if="latest" class="col-span-full text-muted">Revisa la última evaluación. Al guardar se añadirá una nueva al historial.</p>
                <label>Implementación<select name="implemented"><option value="0">En proceso</option><option value="1" :selected="cell.implemented">Implementado</option></select></label>
                <PositionField :positions="data.positions" :staffed="data.staffed" :company-id="cell.company_id" :value="cell.owner_position_id"/>
                <section class="col-span-full grid gap-2 rounded-lg border border-line bg-soft p-3">
                    <h4 class="font-semibold">Medidas vinculadas<span v-if="historical && data.filters.date"> al {{ versionDate(data.filters.date) }}</span></h4>
                    <ul v-if="measures.length" class="grid gap-1">
                        <li v-for="{ measure } in measures" :key="measure.id" class="wrap-anywhere">
                            {{ measure.name }} <span class="text-muted">· {{ measure.owner }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted">Sin medidas vinculadas. Puedes guardar la evaluación.</p>
                    <p v-if="historical" class="text-sm text-muted">La evaluación se guardará con la fecha y las medidas de hoy, {{ versionDate(data.today) }}.</p>
                    <p v-else-if="data.manage" class="text-sm text-muted">Para agregar o vincular medidas, vuelve a Implementación.</p>
                </section>
                <label v-if="!draft.detailed" class="col-span-full">Justificación<textarea v-model="draft.justification" name="justification" required maxlength="4000"/></label>
                <label class="col-span-full">Documento asociado<select v-model="draft.document_version_id" name="document_version_id">
                    <option value="">Sin documento</option><option v-for="p in data.policies" :key="p.id" :value="p.id">{{p.title}} · v{{p.number}}</option>
                </select></label>
                <p v-if="latest?.document_version_id && !data.policies.some(p=>p.id===latest?.document_version_id)" class="col-span-full text-muted">La versión documental anterior ya no está disponible para esta evaluación.</p>
                <div class="col-span-full border-t border-line pt-3">
                    <label><input v-model="draft.detailed" type="checkbox" name="detailed" value="1">Análisis detallado</label>
                    <p class="text-sm text-muted">Añade el nivel proyectado tras las mejoras y justifica cada nivel por separado.</p>
                </div>
                <p v-if="!availableEvidence.length" class="col-span-full rounded-lg bg-soft p-3 text-muted">
                    {{draft.detailed?'Desactiva el análisis detallado para guardar solo la implementación.':'Puedes guardar la implementación.'}}
                    Para evaluar la madurez necesitas una evidencia aprobada y vigente de este alcance.
                </p>
                <p v-else-if="latest?.current_level!=null && !availableEvidence.some(v=>v.id===latest?.version_id)" class="col-span-full text-muted">La evidencia anterior ya no está disponible para esta evaluación. Selecciona una evidencia vigente para registrar la madurez.</p>
                <p v-else-if="!draft.detailed" class="col-span-full text-muted">Para evaluar madurez indica ambos niveles de 0 a 5 y elige una evidencia vigente.</p>
                <template v-if="draft.detailed">
                    <section class="col-span-full rounded-lg bg-soft p-4">
                        <h3>Escala de madurez</h3>
                        <ol start="0" class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                            <li v-for="item in maturityScale" :key="item.level">
                                <strong>{{item.level}} · {{item.name}}</strong>
                                <p class="text-muted">{{item.criterion}}</p>
                            </li>
                        </ol>
                    </section>
                    <div v-for="level in maturityLevels" :key="level.field" class="col-span-full grid gap-3 sm:grid-cols-[12rem_1fr]">
                        <label>{{level.title}}
                            <input v-model="draft[level.field]" type="number" :name="level.field" min="0" max="5" required :disabled="!availableEvidence.length">
                        </label>
                        <label>{{level.prompt}}
                            <textarea v-model="draft[level.reason]" :name="level.reason" required maxlength="4000" :disabled="!availableEvidence.length"/>
                        </label>
                    </div>
                </template>
                <template v-else>
                    <label>Nivel actual<input v-model="draft.current_level" type="number" name="current_level" min="0" max="5" :disabled="!availableEvidence.length" :required="rating"></label>
                    <label>Nivel objetivo<input v-model="draft.target_level" type="number" name="target_level" min="0" max="5" :disabled="!availableEvidence.length" :required="rating"></label>
                </template>
                <label class="col-span-full">Evidencia{{rating?' (obligatoria)':''}}<select v-model="draft.version_id" name="version_id" :disabled="!availableEvidence.length" :required="rating"><option value="">{{rating?'Selecciona una evidencia':'Sin evidencia'}}</option>
                    <option v-for="v in availableEvidence" :key="v.id" :value="v.id">{{v.title}} · v{{v.number}}</option>
                </select></label>
            </template>
        </PostForm>
    </section>
</template>
