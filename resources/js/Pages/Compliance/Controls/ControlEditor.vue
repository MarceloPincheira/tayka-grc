<script setup lang="ts">
import { computed, onMounted, ref, useId } from 'vue'
import PositionField from '../../../Design/PositionField.vue'
import TButton from '../../../Design/TButton.vue'
import { assessmentDraft, assessmentTitle } from './assessment'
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
defineEmits<{ cancel: [], saved: [], dirty: [], evidence: [] }>()
const operation = {
    assess: { title: assessmentTitle(props.cell.history[0]), path: 'evaluaciones', submit: 'Guardar evaluación' },
    assign: { title: 'Asignar cargo responsable', path: 'cargo', submit: 'Asignar cargo' },
    reuse: { title: 'Reutilizar respaldo', path: 'reutilizar', submit: 'Vincular evidencia' },
}[props.mode]
const latest = computed(() => props.cell.history[0])
const measures = computed(() => measuresForControl(props.data.measures, props.cell.id))
const historical = computed(() => props.data.filters.date && props.data.filters.date !== props.data.today)
const availableEvidence = computed(() => props.cell.documents.filter(file => file.available_today))
const draft = ref(assessmentDraft(latest.value, availableEvidence.value, props.data.policies))
const rated = computed(() => latest.value?.current_level != null)
const rating = computed(() => rated.value || draft.value.detailed || draft.value.current_level !== '' || draft.value.target_level !== '')
const detailed = computed(() => availableEvidence.value.length > 0 && draft.value.detailed)
const levels = computed(() => detailed.value ? maturityLevels : maturityLevels.filter(level => level.field !== 'projected_level'))
const disabled = computed(() => props.mode === 'reuse' ? !props.reusable.length
    : !props.data.positions.length || (props.mode === 'assess' && rated.value && !availableEvidence.value.length))
const levelId = useId()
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
                <p v-if="rated" class="col-span-full text-muted">Al guardar se actualizarán los niveles vigentes. La evaluación anterior quedará en el historial.</p>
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
                <label v-if="!detailed" class="col-span-full">Justificación<textarea v-model="draft.justification" name="justification" required maxlength="4000"/></label>
                <label class="col-span-full">Documento asociado<select v-model="draft.document_version_id" name="document_version_id">
                    <option value="">Sin documento</option><option v-for="p in data.policies" :key="p.id" :value="p.id">{{p.title}} · v{{p.number}}</option>
                </select></label>
                <p v-if="latest?.document_version_id && !data.policies.some(p=>p.id===latest?.document_version_id)" class="col-span-full text-muted">La versión documental anterior ya no está disponible para esta evaluación.</p>
                <section class="col-span-full grid min-w-0 gap-4 border-t border-line pt-4" aria-label="Evaluación de madurez">
                    <div>
                        <h4 class="font-semibold">Madurez del control</h4>
                        <p class="mt-1 text-sm text-muted">El nivel actual y el objetivo alimentan la matriz de Madurez de este alcance. La escala de 0 a 5 está inspirada en COBIT.</p>
                    </div>
                    <div v-if="!availableEvidence.length" class="grid justify-items-start gap-3 rounded-lg bg-soft p-4">
                        <p class="text-sm text-muted">Para evaluar la madurez necesitas una evidencia aprobada y vigente de este alcance.
                            {{ rated ? 'El nivel registrado se conserva hasta que puedas reevaluarlo.' : 'Mientras tanto, puedes guardar la implementación.' }}
                        </p>
                        <TButton variant="secondary" size="sm" @click="$emit('evidence')">Ir a Evidencias</TButton>
                    </div>
                    <template v-else>
                        <p v-if="rated && !availableEvidence.some(v=>v.id===latest?.version_id)" class="text-sm text-muted">
                            La evidencia anterior ya no está disponible para esta evaluación. Selecciona un respaldo vigente.
                        </p>
                        <label>Evidencia<select v-model="draft.version_id" name="version_id" :required="rating">
                            <option value="">{{rating?'Selecciona una evidencia':'Sin evidencia'}}</option>
                            <option v-for="v in availableEvidence" :key="v.id" :value="v.id">{{v.title}} · v{{v.number}}</option>
                        </select></label>
                    </template>
                    <details class="rounded-lg bg-soft p-3">
                        <summary class="cursor-pointer font-semibold">Qué significa cada nivel</summary>
                        <ol start="0" class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                            <li v-for="item in maturityScale" :key="item.level">
                                <strong>{{item.level}} · {{item.name}}</strong>
                                <p class="text-muted">{{item.criterion}}</p>
                            </li>
                        </ol>
                    </details>
                    <template v-if="availableEvidence.length">
                        <div class="grid gap-1">
                            <label><input v-model="draft.detailed" type="checkbox" name="detailed" value="1">Análisis detallado</label>
                            <p class="text-sm text-muted">Añade el nivel proyectado y justifica cada nivel.</p>
                        </div>
                        <div class="grid gap-4" :class="{ 'sm:grid-cols-2': !detailed }">
                            <div v-for="level in levels" :key="level.field" class="grid min-w-0 content-start gap-2"
                                :class="{ 'rounded-lg border border-line p-3': detailed }">
                                <label :for="levelId + level.field">{{ level.title }}</label>
                                <select :id="levelId + level.field" v-model="draft[level.field]" :name="level.field" :required="rating"
                                    :aria-describedby="levelId + level.field + '-criterion'">
                                    <option value="">Selecciona un nivel</option>
                                    <option v-for="item in maturityScale" :key="item.level" :value="item.level">{{item.level}} · {{item.name}}</option>
                                </select>
                                <p :id="levelId + level.field + '-criterion'" class="text-sm text-muted" aria-live="polite">
                                    {{ maturityScale.find(item => item.level === draft[level.field])?.criterion }}
                                </p>
                                <label v-if="detailed">{{level.prompt}}
                                    <textarea v-model="draft[level.reason]" :name="level.reason" required rows="3" maxlength="4000"/>
                                </label>
                            </div>
                        </div>
                    </template>
                </section>
            </template>
        </PostForm>
    </section>
</template>
