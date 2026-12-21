<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { RotateCcw } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import GuidedAssessment from '../Assessment/GuidedAssessment.vue'
import FactorHistory from '../Assessment/FactorHistory.vue'
import { formatRisk } from '../../../Design/guidedRisk'
import TRiskMatrix from '../../../Design/TRiskMatrix.vue'
import { validPoint, validScale, type RiskPoint } from '../../../Design/riskMatrix'
import TStatus from '../../../Design/TStatus.vue'
import TaskForm from '../Actions/TaskForm.vue'
import TaskEditor from '../Actions/TaskEditor.vue'
import PositionField from '../../../Design/PositionField.vue'
import Choices from '../Shared/Choices.vue'
import Files from '../Shared/Files.vue'
import { date, descriptions, scoped, type Entry, type Options } from '../models'

const props = defineProps<{ entry: Entry; options: Options; officer: boolean; today: string }>()
const kind = ref('simulacion')
const initial = computed(() => props.entry.projected ?? props.entry.residual ?? props.entry.inherent)
const scale = ref(initial.value?.scale ?? 5)
const impact = ref(initial.value?.impact ?? 1)
const likelihood = ref(initial.value?.likelihood ?? 1)
const preview = ref(false)
const saving = ref(false)
const point = computed(() => ({ scale: scale.value, likelihood: likelihood.value, impact: impact.value }))
const projected = computed(() => preview.value && kind.value === 'simulacion' && validPoint(point.value)
    ? point.value : props.entry.projected)
function select(point: RiskPoint) {
    likelihood.value = point.likelihood
    impact.value = point.impact
    preview.value = true
}
function resetPoint() {
    const base = kind.value === 'simulacion' ? initial.value
        : (kind.value === 'inherente' ? props.entry.inherent : props.entry.residual) ?? props.entry.inherent
    scale.value = base?.scale ?? 5
    impact.value = base?.impact ?? 1
    likelihood.value = base?.likelihood ?? 1
    preview.value = false
}
watch(kind, resetPoint)
const exception = ref('aceptacion')
const review = ref('')
const decisionVersion = ref(0)
const decisionForm = ref<HTMLDetailsElement>()
async function decisionSaved() {
    if (decisionForm.value) decisionForm.value.open = false
    decisionVersion.value++
    exception.value = 'aceptacion'
    review.value = ''
    await nextTick()
    document.getElementById('decision-' + props.entry.decisions[0]?.id)?.focus()
}
const selected = computed(() => Object.keys((kind.value === 'simulacion' ? props.entry.projected?.support : null)
    ?? props.entry.residual?.support ?? Object.fromEntries(props.entry.controls.map(c => [c.id, []]))).map(Number))
</script>

<template>
    <section class="ds-panel grid min-w-0 grid-cols-1 gap-4">
        <TaskEditor v-if="entry.manage" :key="entry.name" secondary title="Corregir título">
            <TaskForm :action="'/riesgos/' + entry.id + '/titulo'" submit="Guardar título" class="mt-4">
                <input type="hidden" name="previous_name" :value="entry.name" />
                <label class="grid gap-1.5 font-medium sm:col-span-2">Título del escenario
                    <input class="ds-input" name="name" :value="entry.name" maxlength="255" required />
                </label>
            </TaskForm>
        </TaskEditor>
        <GuidedAssessment v-if="entry.method && entry.method !== 'simple'" :key="entry.id" :method="entry.method" :entry="entry" :today="today" :options="options" />
        <template v-else>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="ds-title">Matriz de riesgo</h2>
            <TButton v-if="entry.manage && kind === 'simulacion'" size="sm" variant="secondary"
                     :disabled="!preview || saving" @click="resetPoint">
                <template #icon><RotateCcw /></template>Restablecer proyección
            </TButton>
        </div>
        <TRiskMatrix :scale="validScale(scale) ? scale : initial?.scale ?? 5"
                     :inherent="entry.inherent" :residual="entry.residual" :projected="projected" :pending="entry.pending"
                     :editable="entry.manage && kind === 'simulacion' && validScale(scale)" :inert="saving" @select="select" />
        <TaskEditor id="evaluacion" v-if="entry.manage" title="Evaluación y simulación">
            <TaskForm class="mt-4" :action="'/riesgos/' + entry.id + '/evaluaciones'" @saved="resetPoint" @busy="saving = $event" :submit="kind === 'simulacion' ? 'Guardar borrador privado' : 'Registrar evaluación'">
                <label class="grid gap-1.5 font-medium">Tipo de evaluación
                    <select v-model="kind" name="kind" class="ds-input">
                        <option value="simulacion">Simulación privada</option><option value="inherente">Inherente</option><option value="residual">Residual actual</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Fecha de evaluación
                    <input class="ds-input min-w-0" name="assessed_on" type="date" :value="today" :max="today" required />
                </label>
                <div class="grid gap-4 sm:col-span-2 md:grid-cols-3" @input="preview = true">
                    <label class="grid gap-1.5 font-medium">Escala por eje
                        <input name="scale" class="ds-input" type="number" min="2" max="100" required v-model.number="scale" />
                    </label>
                    <label class="grid gap-1.5 font-medium">Probabilidad
                        <input name="likelihood" class="ds-input" type="number" min="1" :max="scale" required v-model.number="likelihood" />
                    </label>
                    <label class="grid gap-1.5 font-medium">Impacto
                        <input name="impact" class="ds-input" type="number" min="1" :max="scale" required v-model.number="impact" />
                    </label>
                </div>
                <p v-if="kind === 'simulacion' && scale > 10" class="text-muted sm:col-span-2">En escalas mayores de 10, introduce la probabilidad y el impacto en los campos numéricos.</p>
                <p v-if="!validPoint(point)" class="text-danger sm:col-span-2" role="status">Elige una escala de 2 a 100 y valores enteros dentro de esa escala.</p>
                <p v-else class="rounded-lg bg-soft p-3 sm:col-span-2" role="status"><strong>{{ descriptions[kind] }} · {{ likelihood * impact }} / {{ scale ** 2 }}</strong>
                    <span class="ml-2 text-muted">{{ kind === 'simulacion' ? 'El borrador conserva la evaluación vigente y queda fuera del plan y del comité.'
                        : kind === 'inherente' ? 'Estima la exposición antes de considerar los controles.' : 'Selecciona solo controles verificados en la fecha indicada.' }}</span>
                </p>
                <Choices :key="kind" name="controls" label="Controles de esta evaluación" :options="scoped(options.controls,entry.company_id)" :selected="selected" />
                <label class="grid gap-1.5 font-medium sm:col-span-2">Justificación
                    <textarea class="ds-input h-auto py-2" name="justification" rows="3" maxlength="5000" required />
                </label>
            </TaskForm>
        </TaskEditor>
        </template>
        <details v-if="entry.history.length">
            <summary class="font-semibold text-brand">Historial de evaluaciones · {{ entry.history.length }}</summary>
            <article v-for="h in entry.history" :key="h.id" class="mt-4 grid gap-2 border-t border-line pt-3">
                <p><strong>{{ descriptions[h.kind] }} · {{ formatRisk(h.score) }} / {{ entry.method === 'asset' ? 80 : h.scale ** 2 }}</strong>
                    <span v-if="!h.factors"> ({{ h.likelihood }} × {{ h.impact }})</span> · {{ date(h.assessed_on) }} · {{ h.author }} · #{{ h.id }}</p>
                <FactorHistory v-if="h.factors" :factors="h.factors" :baseline="h.baseline_id" />
                <p class="whitespace-pre-wrap">{{ h.justification }}</p>
                <div v-for="(list, control) in h.support" :key="control" class="flex flex-wrap items-center gap-2">
                    <span>Control #{{ control }}</span><Files :versions="list" />
                </div>
            </article>
        </details>
    </section>
    <section class="ds-panel grid gap-4">
        <h2 class="ds-title">Escenario del riesgo</h2>
        <dl class="grid gap-3 md:grid-cols-3">
            <div><dt class="ds-label">{{ entry.method === 'process' ? 'Proceso' : 'Activo' }}</dt><dd>{{ (entry.method === 'process' ? entry.process : entry.asset) ?? 'Acceso restringido' }}</dd></div>
            <div><dt class="ds-label">Amenaza</dt><dd>{{ entry.threat }}</dd></div>
            <div><dt class="ds-label">Vulnerabilidad</dt><dd>{{ entry.vulnerability }}</dd></div>
        </dl>
        <details name="editar-registro" v-if="entry.manage">
            <summary class="font-semibold text-brand">{{ entry.owner_position_id ? 'Cambiar cargo propietario' : 'Asignar cargo propietario' }}</summary>
            <TaskForm class="mt-4" :action="'/riesgos/' + entry.id + '/propietario'" submit="Guardar propietario"
                :disabled="!options.positions?.length">
                <input type="hidden" name="previous_owner_position_id" :value="entry.owner_position_id ?? ''" />
                <PositionField :key="entry.owner_position_id ?? 'pending'" label="Propietario (cargo)" :positions="options.positions ?? []"
                    :staffed="options.staffed ?? {}" :company-id="entry.company_id" />
            </TaskForm>
        </details>
        <div v-if="entry.controls.length" class="flex flex-wrap gap-3">
            <Link v-for="o in entry.controls" :key="o.id" :href="'/riesgos?control=' + o.id" class="text-brand hover:underline">Impacto de {{ o.name }}</Link>
        </div>
    </section>
    <section class="ds-panel grid gap-4">
        <h2 class="ds-title">Aceptaciones y excepciones</h2>
        <p v-if="!entry.decisions.length" class="text-muted">Aún no hay decisiones registradas.</p>
        <article v-for="d in entry.decisions" :key="d.id" :id="'decision-' + d.id" tabindex="-1" class="grid gap-2 border-l-2 border-line pl-4">
            <div class="flex flex-wrap items-center gap-3">
                <strong>{{ descriptions[d.kind] }} #{{ d.id }}</strong>
                <TStatus :tone="d.status === 'vigente' ? 'success' : d.status === 'pendiente' ? 'warning' : 'danger'">{{ descriptions[d.status] }}</TStatus>
                <Link v-if="d.topic_id && officer" :href="'/comite#asunto-' + d.topic_id" class="font-medium text-brand">Abrir asunto</Link>
            </div>
            <p>Condiciones · {{ d.conditions }}</p><p>Límites · {{ d.limits }}</p>
            <p v-if="d.compensation">Controles compensatorios · {{ d.compensation }}</p>
            <p class="text-xs text-muted">Revisión {{ date(d.review_on) }} · Vencimiento {{ date(d.expires_on) }}</p>
        </article>
        <details ref="decisionForm" name="editar-registro" v-if="entry.manage">
            <summary class="font-semibold text-brand">Aceptar riesgo o solicitar una excepción</summary>
            <TaskForm :key="decisionVersion" class="mt-4" :action="'/riesgos/' + entry.id + '/decisiones'" :submit="exception === 'excepcion' ? 'Solicitar al comité' : 'Registrar aceptación'" @saved="decisionSaved">
                <label class="grid content-start gap-1.5 font-medium">Decisión
                    <select name="kind" class="ds-input" v-model="exception">
                        <option value="aceptacion">Aceptación</option><option value="excepcion">Excepción</option>
                    </select>
                </label>
                <p class="self-center text-muted">{{ exception === 'excepcion' ? 'El comité revisará la solicitud. Indica los controles compensatorios y la fecha de revisión.' : 'La aceptación tendrá vigencia al guardarse. Si defines un vencimiento, no se renovará automáticamente.' }}</p>
                <label class="grid gap-1.5 font-medium">Condiciones<textarea name="conditions" class="ds-input h-auto py-2" rows="3" maxlength="5000" required /></label>
                <label class="grid gap-1.5 font-medium">Límites<textarea name="limits" class="ds-input h-auto py-2" rows="3" maxlength="5000" required /></label>
                <label class="grid gap-1.5 font-medium">Controles compensatorios<textarea name="compensation" class="ds-input h-auto py-2" rows="3" maxlength="5000" :required="exception === 'excepcion'" /></label>
                <label class="grid gap-1.5 font-medium">Revisión<input v-model="review" name="review_on" type="date" class="ds-input min-w-0" :min="today" :required="exception === 'excepcion'" /></label>
                <label class="grid gap-1.5 font-medium">Vencimiento opcional<input name="expires_on" type="date" class="ds-input min-w-0" :min="review || today" /></label>
            </TaskForm>
        </details>
    </section>
</template>
