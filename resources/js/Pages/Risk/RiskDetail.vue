<script setup lang="ts">
import { computed, nextTick, ref, useId } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Check, Circle, Diamond } from 'lucide-vue-next'
import TStatus from '../../Design/TStatus.vue'
import TaskForm from './TaskForm.vue'
import PositionField from '../../Design/PositionField.vue'
import Choices from './Choices.vue'
import Files from './Files.vue'
import { date, descriptions, scoped, type Entry, type Options } from './models'

const props = defineProps<{ entry: Entry; options: Options; officer: boolean; today: string }>()
const scores = { inherent: 'Inherente', residual: 'Residual actual', projected: 'Proyección privada' } as const
const model = props.entry.projected ?? props.entry.residual ?? props.entry.inherent
const scale = ref(model?.scale ?? 5)
const impact = ref(model?.impact ?? 1)
const likelihood = ref(model?.likelihood ?? 1)
const kind = ref('simulacion')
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
const matrixId = useId()
const axis = computed(() => Number.isInteger(scale.value) && scale.value >= 2 && scale.value <= 10
    ? Array.from({ length: scale.value }, (_, i) => i + 1) : [])
const selected = computed(() => Object.keys((kind.value === 'simulacion' ? props.entry.projected?.support : null)
    ?? props.entry.residual?.support ?? Object.fromEntries(props.entry.controls.map(c => [c.id, []]))).map(Number))
const inRange = computed(() => axis.value.includes(likelihood.value) && axis.value.includes(impact.value))
function move(event: KeyboardEvent, probability: number, consequence: number) {
    switch (event.key) {
        case 'ArrowUp': probability++; break
        case 'ArrowDown': probability--; break
        case 'ArrowLeft': consequence--; break
        case 'ArrowRight': consequence++; break
        default: return
    }
    event.preventDefault()
    if (!axis.value.includes(probability) || !axis.value.includes(consequence)) return
    likelihood.value = probability
    impact.value = consequence
    document.getElementById(matrixId + '-' + probability + '-' + consequence)?.focus()
}
</script>

<template>
    <section class="ds-panel grid gap-4">
        <h2 class="ds-title">Escenario del riesgo</h2>
        <dl class="grid gap-3 md:grid-cols-3">
            <div><dt class="ds-label">Activo</dt><dd>{{ entry.asset ?? 'Acceso restringido' }}</dd></div>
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
        <h2 class="ds-title">Evaluaciones y simulación</h2>
        <dl class="grid gap-3 md:grid-cols-3">
            <div v-for="(label, key) in scores" :key="key" class="grid content-start gap-2 rounded-xl border border-line p-4"
                :class="key === 'projected' ? 'bg-teal-50/60' : 'bg-soft'">
                <dt class="flex items-center gap-2 font-semibold">
                    <component :is="key === 'inherent' ? Diamond : key === 'residual' ? Circle : Check" :size="14" aria-hidden="true" /> {{ label }}
                </dt>
                <template v-if="entry[key]">
                    <dd class="flex flex-wrap items-center gap-3 tabular-nums">
                        <strong class="font-display text-2xl">{{ entry[key].score }} <span class="text-sm text-muted">/ {{ entry[key].scale ** 2 }}</span></strong>
                        <span class="text-muted">{{ entry[key].likelihood }} × {{ entry[key].impact }}</span>
                    </dd>
                    <dd class="text-xs text-muted">{{ date(entry[key].assessed_on) }}</dd>
                    <dd v-if="key === 'residual' && entry.pending"><TStatus tone="warning">Verificación pendiente</TStatus></dd>
                </template>
                <dd v-else class="text-muted">{{ key === 'projected' ? 'Sin borrador' : 'Sin evaluar' }}</dd>
            </div>
        </dl>
        <details id="evaluacion" class="scroll-mt-4 target:rounded-lg target:bg-soft target:p-4" name="editar-registro" v-if="entry.manage">
            <summary class="font-semibold text-brand">Evaluar riesgo o simular cambios</summary>
            <TaskForm class="mt-4" :action="'/riesgos/' + entry.id + '/evaluaciones'" :submit="kind === 'simulacion' ? 'Guardar borrador privado' : 'Registrar evaluación'">
                <label class="grid gap-1.5 font-medium">Tipo de evaluación
                    <select v-model="kind" name="kind" class="ds-input">
                        <option value="simulacion">Simulación privada</option><option value="inherente">Inherente</option><option value="residual">Residual actual</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Fecha de evaluación
                    <input class="ds-input min-w-0" name="assessed_on" type="date" :value="today" :max="today" required />
                </label>
                <div class="grid gap-4 sm:col-span-2 md:grid-cols-3">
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
                <div v-if="kind === 'simulacion' && axis.length" class="overflow-auto sm:col-span-2">
                    <table class="mx-auto w-full max-w-xl border-separate border-spacing-1 text-center tabular-nums">
                        <caption class="mb-2 font-semibold">Proyección · Probabilidad por fila e impacto por columna
                            <span class="mt-1 block text-xs font-normal text-muted">Elige una celda o usa las flechas del teclado para cambiar la proyección.</span>
                        </caption>
                        <tbody>
                            <tr v-for="p in [...axis].reverse()" :key="p">
                                <th scope="row" class="text-muted">{{ p }}</th>
                                <td v-for="i in axis" :key="i">
                                    <button type="button" class="relative h-11 w-full min-w-10 rounded-lg font-semibold hover:ring-1 hover:ring-brand focus-visible:outline-offset-1"
                                        :id="matrixId + '-' + p + '-' + i" @keydown="move($event, p, i)"
                                        :tabindex="(inRange ? p === likelihood && i === impact : p === 1 && i === 1) ? 0 : -1"
                                        :class="p === likelihood && i === impact ? 'bg-brand text-white' : 'bg-soft text-ink'"
                                        :aria-label="'Probabilidad ' + p + ', impacto ' + i + ', proyectado ' + (p*i)"
                                        :aria-pressed="p === likelihood && i === impact" @click="likelihood = p; impact = i">
                                        <Diamond v-if="entry.inherent?.scale === scale && entry.inherent.likelihood === p && entry.inherent.impact === i" class="absolute top-1 left-1" :size="10" />
                                        <Circle v-if="entry.residual?.scale === scale && entry.residual.likelihood === p && entry.residual.impact === i" class="absolute top-1 right-1" :size="10" />
                                        {{ p*i }}
                                    </button>
                                </td>
                            </tr>
                            <tr><td /><th scope="col" v-for="i in axis" :key="i" class="text-muted">{{ i }}</th></tr>
                        </tbody>
                    </table>
                </div>
                <p v-else-if="kind === 'simulacion' && scale > 10" class="text-muted sm:col-span-2">En escalas mayores de 10, introduce la probabilidad y el impacto en los campos numéricos.</p>
                <p class="rounded-lg bg-soft p-3 sm:col-span-2" role="status"><strong>{{ descriptions[kind] }} · {{ likelihood * impact }} / {{ scale ** 2 }}</strong>
                    <span class="ml-2 text-muted">{{ kind === 'simulacion' ? 'El borrador conserva la evaluación vigente y queda fuera del plan y del comité.'
                        : kind === 'inherente' ? 'Estima la exposición antes de considerar los controles.' : 'Selecciona solo controles verificados en la fecha indicada.' }}</span>
                </p>
                <Choices :key="kind" name="controls" label="Controles de esta evaluación" :options="scoped(options.controls,entry.company_id)" :selected="selected" />
                <label class="grid gap-1.5 font-medium sm:col-span-2">Justificación
                    <textarea class="ds-input h-auto py-2" name="justification" rows="3" maxlength="5000" required />
                </label>
            </TaskForm>
        </details>
        <details v-if="entry.history.length">
            <summary class="font-semibold text-brand">Historial de evaluaciones · {{ entry.history.length }}</summary>
            <article v-for="h in entry.history" :key="h.id" class="mt-4 grid gap-2 border-t border-line pt-3">
                <p><strong>{{ descriptions[h.kind] }} · {{ h.score }} / {{ h.scale ** 2 }}</strong> ({{ h.likelihood }} × {{ h.impact }}) · {{ date(h.assessed_on) }} · {{ h.author }}</p>
                <p class="whitespace-pre-wrap">{{ h.justification }}</p>
                <div v-for="(list, control) in h.support" :key="control" class="flex flex-wrap items-center gap-2">
                    <span>Control #{{ control }}</span><Files :versions="list" />
                </div>
            </article>
        </details>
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
