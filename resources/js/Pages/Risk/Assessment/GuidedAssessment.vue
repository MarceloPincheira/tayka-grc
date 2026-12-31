<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import TGuidedRiskMatrix from '../../../Design/TGuidedRiskMatrix.vue'
import { calculateRisk, controlFactor, formatRisk, riskBand, type GuidedMethod, type RiskFactors } from '../../../Design/guidedRisk'
import Choices from '../Shared/Choices.vue'
import TaskForm from '../Actions/TaskForm.vue'
import TaskEditor from '../Actions/TaskEditor.vue'
import { dimensions, exposure, process, effectiveness, protectionTypes } from './factorFields'
import { date, descriptions, methods, scoped, type Entry, type Options } from '../models'

const props = defineProps<{ entry: Entry; method: GuidedMethod; options: Options; today: string }>()
type Phase = 'inherente' | 'residual' | 'simulacion'
const kind = ref<Phase>(!props.entry.can.assess ? 'simulacion' : props.entry.inherent ? 'residual' : 'inherente')
const assessedOn = ref(props.today)
const notes = ref('')
const asset = computed(() => props.method === 'asset')
const derived = computed(() => kind.value !== 'inherente')
const baseline = computed(() => derived.value
    ? props.entry.history.find(h => h.kind === 'inherente' && h.assessed_on <= assessedOn.value)
    : undefined)
const controls = ref<number[]>([])
const draft = ref<RiskFactors>({})
const touched = ref(false)
const expanded = ref(false)
function reset() {
    const last = kind.value === 'simulacion' ? props.entry.projected ?? props.entry.residual : props.entry.residual
    const compatible = baseline.value && last?.baseline_id === baseline.value.id ? last : undefined
    const source = derived.value ? compatible ?? baseline.value : props.entry.inherent
    const visible = scoped(props.options.controls, props.entry.company_id)
    controls.value = Object.keys(compatible?.support ?? {}).map(Number).filter(id => visible.some(c => id === c.id))
    draft.value = { ...source?.factors }
    if (draft.value.control_type === 'none') delete draft.value.control_type
    notes.value = ''
    touched.value = false
}
watch([kind, () => baseline.value?.id], reset, { immediate: true })
const protection = computed(() => !asset.value && derived.value && controls.value.length > 0)
const inputs = computed(() => asset.value ? [...(derived.value ? [] : dimensions), ...exposure]
    : !derived.value ? process : protection.value ? effectiveness : [])
const factors = computed(() => {
    if (!derived.value) return draft.value
    if (!baseline.value?.factors) return
    if (asset.value) return { ...baseline.value.factors, threat: draft.value.threat, vulnerability: draft.value.vulnerability }
    if (!protection.value) return { ...baseline.value.factors, control_type: 'none' as const }
    if (!draft.value.control_type || draft.value.control_type === 'none') return
    return { ...baseline.value.factors, ...draft.value }
})
const calculation = computed(() => factors.value && calculateRisk(props.method, factors.value))
const preview = computed(() => expanded.value && touched.value && calculation.value
    ? { ...calculation.value, baseline_id: baseline.value?.id } : undefined)
const needsControls = computed(() => kind.value === 'residual' && baseline.value && calculation.value
    && calculation.value.score < baseline.value.score && !controls.value.length)
function saved() {
    if (kind.value === 'inherente') kind.value = 'residual'
    reset()
}
</script>

<template>
    <h2 class="ds-title">Matriz de riesgo · {{ methods[method] }}</h2>
    <TGuidedRiskMatrix :method="method" :inherent="entry.inherent" :residual="entry.residual"
        :projected="entry.projected" :pending="entry.pending" :preview="preview" :kind="kind" />
    <TaskEditor v-if="entry.manage" id="evaluacion" title="Evaluación y simulación" class="border-t border-line pt-4"
        @toggle="(event: Event) => expanded = (event.target as HTMLDetailsElement).open">
        <TaskForm class="mt-4" :action="'/riesgos/' + entry.id + '/evaluaciones'" :disabled="!calculation || !!needsControls"
            :submit="kind === 'simulacion' ? 'Guardar borrador privado' : 'Registrar evaluación'" @saved="saved">
            <label class="grid gap-1.5 font-medium">Tipo de evaluación
                <select v-model="kind" name="kind" class="ds-input">
                    <option v-if="entry.can.assess" value="inherente">Inherente</option>
                    <option v-if="entry.can.assess" value="residual" :disabled="!entry.inherent">Residual actual</option>
                    <option v-if="entry.can.simulate" value="simulacion" :disabled="!entry.inherent">Simulación privada</option>
                </select>
            </label>
            <label class="grid gap-1.5 font-medium">Fecha de evaluación
                <input v-model="assessedOn" name="assessed_on" class="ds-input min-w-0" type="date" :max="today" required />
            </label>
            <p v-if="derived && !baseline" role="alert" class="text-warning sm:col-span-2">Elige una fecha con evaluación inherente o registra primero el inherente.</p>
            <template v-else>
                <div v-if="baseline" class="grid gap-1 rounded-lg bg-soft p-3 sm:col-span-2">
                    <input type="hidden" name="baseline_id" :value="baseline.id" />
                    <strong>Inherente #{{ baseline.id }} · {{ date(baseline.assessed_on) }} · {{ formatRisk(baseline.score) }} / {{ asset ? 80 : 25 }}</strong>
                    <span v-if="asset">Confidencialidad {{ baseline.factors?.confidentiality }} · Integridad {{ baseline.factors?.integrity }} · Disponibilidad {{ baseline.factors?.availability }}</span>
                    <span v-else>Probabilidad {{ baseline.likelihood }} × impacto {{ baseline.impact }}</span>
                    <p class="text-muted">{{ kind === 'simulacion' ? 'El borrador es privado y conserva la evaluación vigente.' : 'Para reducir el riesgo, elige controles verificados en la fecha de evaluación.' }}</p>
                </div>
                <p v-else class="text-muted sm:col-span-2">Valora el escenario antes de aplicar controles. Guarda el inherente para poder registrar el residual y simular mejoras.</p>
                <Choices v-if="derived" v-model="controls" name="controls" label="Controles de esta evaluación"
                    :options="scoped(options.controls, entry.company_id)" @update:model-value="touched = true" />
                <label v-if="protection" class="grid gap-1.5 font-medium sm:col-span-2">Tipo de protección del conjunto
                    <select v-model="draft.control_type" name="factors[control_type]" required class="ds-input" @change="touched = true">
                        <option :value="undefined" disabled>Selecciona el tipo de protección</option>
                        <option value="specific">{{ protectionTypes.specific }} · Diseñado para este riesgo</option>
                        <option value="general">{{ protectionTypes.general }} · Compartido con otros procesos</option>
                    </select>
                    <span class="text-xs font-normal text-muted">Valora los cinco aspectos del conjunto de controles. El promedio redondeado determina su grado de protección.</span>
                </label>
                <input v-else-if="derived && !asset" type="hidden" name="factors[control_type]" value="none" />
                <div v-if="inputs.length" class="grid items-end gap-4 sm:col-span-2 md:grid-cols-2" @change="touched = true">
                    <label v-for="item in inputs" :key="item.key" class="grid min-w-0 gap-1.5 font-medium">
                        {{ item.label }}
                        <select v-model="draft[item.key]" :name="'factors['+item.key+']'" class="ds-input w-full min-w-0" required>
                            <option :value="undefined" disabled>Selecciona una opción</option>
                            <option v-for="(label, i) in item.options" :key="label" :value="item.binary ? i : i+1">{{ item.binary ? label : (i+1)+' · '+label }}</option>
                        </select>
                    </label>
                </div>
                <section aria-label="Cálculo de la evaluación" aria-live="polite" class="grid gap-1 rounded-lg bg-teal-50 p-4 sm:col-span-2">
                    <template v-if="calculation && factors">
                        <strong>{{ descriptions[kind] }} · {{ formatRisk(calculation.score) }} / {{ asset ? 80 : 25 }} · {{ riskBand(method,calculation.score).label }}</strong>
                        <span v-if="asset">({{ factors.confidentiality }} + {{ factors.integrity }} + {{ factors.availability }}) ÷ 3 × {{ factors.threat }} × {{ factors.vulnerability }}</span>
                        <span v-else>Probabilidad {{ calculation.likelihood }} × impacto {{ calculation.impact }} × factor {{ formatRisk(controlFactor(factors)!.factor) }}</span>
                    </template>
                    <span v-else>{{ asset ? 'La media de las tres dimensiones se multiplica por la amenaza y la vulnerabilidad.' : derived ? 'Completa el tipo de protección y los cinco aspectos.' : 'La probabilidad es 1 más el número de respuestas afirmativas.' }}</span>
                    <span v-if="needsControls" class="text-warning">Selecciona un control que respalde la reducción.</span>
                </section>
                <label class="grid gap-1.5 font-medium sm:col-span-2">Justificación
                    <textarea v-model="notes" name="justification" rows="3" class="ds-input h-auto py-2" maxlength="5000" required />
                </label>
            </template>
        </TaskForm>
    </TaskEditor>
</template>
